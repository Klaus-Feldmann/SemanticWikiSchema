<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\Application\NullRevisionPolicy;
use MediaWiki\MediaWikiServices;
use MediaWiki\Permissions\Authority;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Title\Title;
use AEWI\SWS\SWSExtension;
use Wikimedia\Rdbms\LikeValue;
use Wikimedia\Rdbms\SelectQueryBuilder;

/** Reads the current parser projection. Visibility is checked before any value or count is returned. */
final class ClassificationLookup {

	public static function readableTitle( object $page, Authority $authority ): ?Title {
		if ( (string)$page->indexed_revision !== (string)$page->page_latest ) {
			return null;
		}
		$title = Title::makeTitle( (int)$page->page_namespace, $page->page_title );
		if ( !$authority->authorizeRead( 'read', $title ) ) {
			return null;
		}
		$extension = SWSExtension::getInstance();
		if ( isset( $page->rev_deleted ) && $extension->getRevisionPolicyRegistry()->getPolicy() instanceof NullRevisionPolicy ) {
			return RevisionRecord::userCanBitfield( (int)$page->rev_deleted, RevisionRecord::DELETED_TEXT, $authority, $title )
				? $title : null;
		}
		$revision = MediaWikiServices::getInstance()->getRevisionLookup()->getRevisionById( (int)$page->page_latest );
		$policy = $extension->getRevisionPolicy();
		return $revision !== null && $revision->userCan( RevisionRecord::DELETED_TEXT, $authority ) &&
			$policy->publishedRevision( $revision )?->getId() === $revision->getId() &&
			$policy->revisionIsReadableBy( $revision, $authority ) ? $title : null;
	}

	private static function query(): SelectQueryBuilder {
		$db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase();
		return $db->newSelectQueryBuilder()
			->select( [ 'page_id', 'page_namespace', 'page_title', 'page_latest', 'rev_deleted',
				'indexed_revision' => 'stamp.pp_value', 'value' => 'pair.pp_value', 'property' => 'pair.pp_propname' ] )
			->from( 'page_props', 'pair' )
			->join( 'page', null, 'page_id = pair.pp_page' )
			->join( 'revision', null, 'rev_id = page_latest' )
			->join( 'page_props', 'stamp', [ 'stamp.pp_page = page_id', 'stamp.pp_propname' => PageClassification::REVISION ] )
			->caller( __METHOD__ );
	}

	/** Read fallback selectors and matching stored values for the requested pages only. */
	public function nodeValues( array $pageIds, Authority $authority, float $deadline ): array {
		if ( !$pageIds ) { return []; }
		$db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase();
		$selected = [];
		foreach ( self::query()->where( [ 'page_id' => $pageIds,
			$db->expr( 'pair.pp_propname', 'LIKE', new LikeValue( SWSSetNodeParserFunction::PREFIX, $db->anyString() ) ) ] )
			->fetchResultSet() as $row ) {
			if ( microtime( true ) >= $deadline ) { throw new \RuntimeException( 'Node lookup deadline reached' ); }
			if ( self::readableTitle( $row, $authority ) !== null ) {
				$selected[(int)$row->page_id][$row->value] = true;
			}
		}
		// More than one distinct declaration is ambiguous; no arbitrary winner.
		$keys = [];
		foreach ( $selected as $id => $fields ) {
			if ( count( $fields ) === 1 ) { $keys[$id] = (string)array_key_first( $fields ); }
		}
		if ( !$keys ) { return []; }
		$types = ( new ClassificationTypeStore() )->load( true );
		$language = MediaWikiServices::getInstance()->getContentLanguage();
		$values = [];
		foreach ( self::query()->where( [ 'page_id' => array_keys( $keys ),
			$db->expr( 'pair.pp_propname', 'LIKE', new LikeValue( PageClassification::PREFIX, $db->anyString() ) ) ] )
			->fetchResultSet() as $row ) {
			if ( microtime( true ) >= $deadline ) { throw new \RuntimeException( 'Node lookup deadline reached' ); }
			$pair = json_decode( $row->value, true );
			$id = (int)$row->page_id;
			if ( !is_array( $pair ) || count( $pair ) !== 2 || $pair[0] !== $keys[$id] ||
				!is_string( $pair[1] ?? null ) || self::readableTitle( $row, $authority ) === null ) { continue; }
			$type = $types[$pair[0]] ?? 'text';
			$value = new ClassificationValue( $type, $pair[1] );
			if ( $value->sortKey === null ) { continue; }
			if ( $type === 'page' ) {
				$target = Title::newFromText( (string)$value->sortKey );
				if ( !$target || !$authority->authorizeRead( 'read', $target ) ) { continue; }
			}
			$values[$id][] = [ 'text' => $value->label( $language ), 'url' => $value->url( $pair[0] ) ];
		}
		return $values;
	}

	/** @return array<string|int,int> Distinct visible pages by name, or by value of the given name. */
	public function counts( Authority $authority, ?string $name ): array {
		$db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase();
		$query = self::query()->where( $db->expr( 'pair.pp_propname', 'LIKE', new LikeValue( PageClassification::PREFIX, $db->anyString() ) ) );
		$prefix = $name === null ? null : substr( json_encode( [ $name ], JSON_THROW_ON_ERROR ), 0, -1 ) . ',';
		$lastId = null;
		$seen = [];
		$counts = [];
		foreach ( $query->orderBy( 'page_id' )->fetchResultSet() as $row ) {
			if ( $prefix !== null && !str_starts_with( $row->value, $prefix ) ) {
				continue;
			}
			if ( $row->page_id !== $lastId ) {
				$lastId = $row->page_id;
				$seen = [];
				$readable = self::readableTitle( $row, $authority ) !== null;
			}
			if ( !$readable ) {
				continue;
			}
			$pair = json_decode( $row->value, true );
			if ( !is_array( $pair ) || count( $pair ) !== 2 || !is_string( $pair[0] ?? null ) ||
				!is_string( $pair[1] ?? null ) || ( $name !== null && $pair[0] !== $name )
			) {
				continue;
			}
			$key = $pair[$name === null ? 0 : 1];
			if ( !isset( $seen[$key] ) ) {
				$counts[$key] = ( $counts[$key] ?? 0 ) + 1;
				$seen[$key] = true;
			}
		}
		uksort( $counts, 'strnatcasecmp' );
		return $counts;
	}

	/** @return array{pages: array<int,Title>, next: ?int} */
	public function pages( Authority $authority, string $name, string $value, int $after, int $limit ): array {
		$db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase();
		$property = PageClassification::property( $name, $value );
		$pages = [];
		do {
			$result = self::query()->where( [ 'pair.pp_propname' => $property, $db->expr( 'page_id', '>', $after ) ] )
				->orderBy( 'page_id' )->limit( 250 )->fetchResultSet();
			foreach ( $result as $row ) {
				$after = (int)$row->page_id;
				$title = self::readableTitle( $row, $authority );
				if ( $title === null ) {
					continue;
				}
				if ( count( $pages ) === $limit ) {
					return [ 'pages' => $pages, 'next' => array_key_last( $pages ) ];
				}
				$pages[$after] = $title;
			}
		} while ( $result->numRows() === 250 );
		return [ 'pages' => $pages, 'next' => null ];
	}
}
