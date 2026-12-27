<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\REST;

use AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions;
use AEWI\SWS\Application\Queries\GetSchemaTable\TableOrderLimitExceeded;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummarySort;
use AEWI\SWS\EntryPoints\ClassificationLookup;
use AEWI\SWS\EntryPoints\ClassificationTypeStore;
use AEWI\SWS\EntryPoints\ClassificationValue;
use AEWI\SWS\EntryPoints\PageClassification;
use InvalidArgumentException;
use MediaWiki\MediaWikiServices;
use MediaWiki\Permissions\Authority;

final class ClassificationTable {

	public const NAME = 'Einordnungen';
	private const MAX_CANDIDATES = 5000;

	public function read( Authority $authority, SchemaTableOptions $options, string $cursor ): array {
		if ( $options->orderKind === null ) {
			$options->orderKind = 'meta';
			$options->descending = $options->sort === SubjectSummarySort::Newest;
			$options->orderColumn = $options->descending ? 'id' : 'label';
		}
		$options->decodeCursor( self::NAME, $cursor );
		$selected = $options->columns;
		if ( $selected === [] && $options->filter ) {
			$selected[] = $options->filter[0];
		}
		$meta = array_intersect( $options->meta, [ 'label', 'id', 'page' ] );
		$displayColumns = $selected;
		$allColumns = $selected === [];
		$services = MediaWikiServices::getInstance();
		$db = $services->getConnectionProvider()->getReplicaDatabase();
		$pages = $db->newSelectQueryBuilder()->select( [ 'page_id', 'page_title', 'page_namespace', 'page_latest', 'indexed_revision' => 'stamp.pp_value' ] )
			->from( 'page_props', 'stamp' )->join( 'page', null, 'page_id = stamp.pp_page' )
			->where( [ 'stamp.pp_propname' => PageClassification::REVISION ] );
		if ( $options->filter ) {
			$pair = PageClassification::pair( ...$options->filter );
			if ( $pair === null ) {
				throw new InvalidArgumentException( 'Invalid classification filter' );
			}
			$pages->join( 'page_props', 'exact', [ 'exact.pp_page = page_id', 'exact.pp_propname' => PageClassification::property( ...$pair ) ] );
		}
		$pages = iterator_to_array( $pages->limit( self::MAX_CANDIDATES + 1 )->caller( __METHOD__ )->fetchResultSet(), false );
		if ( count( $pages ) > self::MAX_CANDIDATES ) {
			throw new TableOrderLimitExceeded( 'Narrow the classification table with an exact filter.' );
		}
		$values = [];
		$rows = [];
		foreach ( $pages as $page ) {
			$title = ClassificationLookup::readableTitle( $page, $authority );
			if ( $title === null ) {
				continue;
			}
			$id = (int)$page->page_id;
			$name = $title->getPrefixedText();
			$rows[$id] = [ 'id' => $id, 'page' => $name, 'label' => [ 'text' => $name, 'page' => $name ] ];
			$values[$id] = [];
		}
		foreach ( array_chunk( array_keys( $values ), 250 ) as $ids ) {
			$properties = $db->newSelectQueryBuilder()->select( [ 'pp_page','pp_propname','pp_value' ] )->from( 'page_props' )
				->where( [ 'pp_page' => $ids, $db->expr( 'pp_propname', 'LIKE', new \Wikimedia\Rdbms\LikeValue( PageClassification::PREFIX, $db->anyString() ) ) ] )
				->caller( __METHOD__ )->fetchResultSet();
			foreach ( $properties as $item ) {
				$pair = json_decode( $item->pp_value, true );
				if ( is_array( $pair ) && array_is_list( $pair ) && count( $pair ) === 2 && is_string( $pair[0] ) && is_string( $pair[1] ) ) {
					$values[$item->pp_page][$pair[0]][] = $pair[1];
					if ( $allColumns ) {
						$displayColumns[$pair[0]] = $pair[0];
					}
				}
			}
		}
		if ( $allColumns ) {
			natcasesort( $displayColumns );
		}
		$displayColumns = array_values( $displayColumns );
		$rows = array_filter( $rows, function ( array $row ) use ( $values, $options, $displayColumns ): bool {
			$fields = $values[$row['id']];
			if ( $options->search !== '' ) {
				$text = array_merge( [ $row['page'] ], ...array_values( array_intersect_key( $fields, array_flip( $displayColumns ) ) ) );
				if ( !str_contains( SchemaTableOptions::normalizeSearch( implode( ' ', $text ) ), $options->search ) ) {
					return false;
				}
			}
			foreach ( $options->columnFilters as $kind => $filters ) {
				foreach ( $filters as $key => $needle ) {
					$text = $kind === 'field' ? implode( ' ', $fields[$key] ?? [] ) :
						( $key === 'id' ? (string)$row['id'] : $row['page'] );
					if ( !str_contains( SchemaTableOptions::normalizeSearch( $text ), $needle ) ) {
						return false;
					}
				}
			}
			return true;
		} );
		$types = ( new ClassificationTypeStore() )->load();
		$language = $services->getContentLanguage();
		$order = $options->orderColumn;
		$kind = $options->orderKind;
		$descending = $options->descending;
		$sortKeys = [];
		if ( $kind === 'field' ) {
			$type = $types[$order] ?? 'text';
			foreach ( $rows as $row ) {
				$id = $row['id'];
				foreach ( $values[$id][$order] ?? [] as $raw ) {
					$value = new ClassificationValue( $type, $raw );
					if ( !isset( $sortKeys[$id] ) || ClassificationValue::compare( $value, $sortKeys[$id], $descending ) < 0 ) {
						$sortKeys[$id] = $value;
					}
				}
			}
		}
		usort( $rows, static function ( array $a, array $b ) use ( $sortKeys, $kind, $order, $descending ): int {
			$left = $a['id'];
			$right = $b['id'];
			$direction = $descending ? -1 : 1;
			if ( $kind === 'field' ) {
				$result = isset( $sortKeys[$left], $sortKeys[$right] )
					? ClassificationValue::compare( $sortKeys[$left], $sortKeys[$right], $descending )
					: ( !isset( $sortKeys[$left] ) <=> !isset( $sortKeys[$right] ) );
				return $result ?: ( $left <=> $right ) * $direction;
			}
			$result = $order === 'id' ? $left <=> $right : strnatcasecmp( $a['page'], $b['page'] );
			return ( $result ?: $left <=> $right ) * $direction;
		} );
		$end = $options->offset + $options->pageSize;
		$next = count( $rows ) > $end ? $options->encodeCursor( self::NAME, 'offset:' . $end ) : null;
		$rows = array_slice( $rows, $options->offset, $options->pageSize );
		foreach ( $rows as &$row ) {
			$row['cells'] = array_map( static function ( string $name ) use ( $row, $types, $values, $language ): array {
				$type = $types[$name] ?? 'text';
				return array_map( static function ( string $raw ) use ( $type, $name, $language ): array {
					$value = new ClassificationValue( $type, $raw );
					if ( $value->sortKey === null ) {
						return [ 'text' => $raw, 'invalid' => true ];
					}
					$cell = [ 'label' => $value->label( $language ), 'url' => $value->url( $name, true ) ];
					if ( $type === 'number' ) {
						$cell['number'] = $value->sortKey;
					}
					return $cell;
				}, $values[$row['id']][$name] ?? [] );
			}, $displayColumns );
		}
		unset( $row );
		return [
			'columns' => array_map( static fn ( string $name ) => [ 'key' => $name, 'label' => $options->headings[$name] ?? $name ], $displayColumns ),
			'meta' => array_values( $meta ), 'rows' => $rows, 'nextCursor' => $next,
			'initialOrder' => [ 'kind' => $kind, 'key' => $order, 'direction' => $descending ? 'desc' : 'asc' ],
			'filterLabel' => $options->filter === null ? null : [ 'field' => $options->filter[0], 'value' => $options->filter[1] ],
		];
	}
}
