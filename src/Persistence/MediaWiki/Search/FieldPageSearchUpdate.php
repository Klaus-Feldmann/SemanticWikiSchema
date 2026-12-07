<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Persistence\MediaWiki\Search;

use AEWI\SWS\SWSExtension;
use MediaWiki\Deferred\DeferredUpdates;
use MediaWiki\MediaWikiServices;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Search\SearchUpdate;
use Wikimedia\Rdbms\IDBAccessObject;

final class FieldPageSearchUpdate {

	public const BATCH_SIZE = 100;

	/** @return list<int> */
	public static function pageIds( int $after, ?string $schema = null ): array {
		$db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase();
		$query = $db->newSelectQueryBuilder()->select( 'page_id' )->from( 'page' )
			->where( [ 'page_namespace' => SWSExtension::NS_FIELD ] )
			->andWhere( $db->expr( 'page_id', '>', $after ) )
			->orderBy( 'page_id' )->limit( self::BATCH_SIZE )->caller( __METHOD__ );
		if ( $schema !== null ) {
			$query->andWhere( 'page_title' . $db->buildLike( $schema . '-', $db->anyString() ) );
		}
		return array_map( 'intval', $query->fetchFieldValues() );
	}

	public static function update( int $pageId ): void {
		$services = MediaWikiServices::getInstance();
		$revision = $services->getRevisionLookup()->getRevisionByPageId( $pageId, 0, IDBAccessObject::READ_LATEST );
		if ( $revision === null || $revision->getPage()->getNamespace() !== SWSExtension::NS_FIELD ) {
			return;
		}
		$content = $revision->getContent( 'main', RevisionRecord::FOR_PUBLIC );
		if ( $content !== null ) {
			( new SearchUpdate( $pageId, $revision->getPage(), $content ) )->doUpdate();
		}
		if ( ExtensionRegistry::getInstance()->isLoaded( 'CirrusSearch' ) ) {
			// CirrusSearch queues its index update when core refreshes links and derived data.
			$services->getWikiPageFactory()->newFromID( $pageId )?->doSecondaryDataUpdates( [
				'defer' => DeferredUpdates::POSTSEND,
				'causeAction' => 'sws-field-search',
				'recursive' => false,
				'freshness' => wfTimestampNow(),
			] );
		}
	}
}
