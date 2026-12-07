<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Persistence\MediaWiki;

use AEWI\SWS\Domain\Identity\SchemaId;
use AEWI\SWS\Domain\Schema\SchemaName;
use AEWI\SWS\EntryPoints\FieldPageLabels;
use AEWI\SWS\EntryPoints\FieldPageMetadata;
use AEWI\SWS\SWSExtension;
use MediaWiki\CommentStore\CommentStoreComment;
use MediaWiki\Content\WikitextContent;
use MediaWiki\MediaWikiServices;
use MediaWiki\Permissions\Authority;
use MediaWiki\Revision\RevisionRecord;
use MediaWiki\Title\Title;
use Wikimedia\Rdbms\IDBAccessObject;

final class FieldPageLabelStore {

	public const CHANGED = 'updated';
	public const PREVIEW = 'would update';
	public const UNCHANGED = 'unchanged';
	public const SKIPPED = 'skipped';
	public const FAILED = 'failed';

	public function sync( int $pageId, Authority $actor, bool $insert = false, bool $apply = true ): string {
		$services = MediaWikiServices::getInstance();
		$sws = SWSExtension::getInstance();
		$revision = $services->getRevisionLookup()->getRevisionByPageId( $pageId, 0, IDBAccessObject::READ_LATEST );
		if ( $revision === null ) {
			return self::SKIPPED;
		}
		$page = $revision->getPage();
		if ( $page->getNamespace() !== SWSExtension::NS_FIELD ||
			preg_match( '/^(S[1-9][0-9]{0,17})-/D', $page->getDBkey(), $match ) !== 1 ||
			!$actor->authorizeRead( 'read', $page ) || !$actor->authorizeWrite( 'edit', $page )
		) {
			return self::SKIPPED;
		}
		$parentText = $revision->getContent( 'main', RevisionRecord::FOR_PUBLIC );
		if ( !$parentText instanceof WikitextContent || $parentText->isRedirect() ||
			$sws->getRevisionPolicy()->publishedRevision( $revision )?->getId() !== $revision->getId()
		) {
			return self::SKIPPED;
		}

		$id = new SchemaId( $match[1] );
		$schemaTitle = Title::makeTitle( SWSExtension::NS_SCHEMA, $id->text );
		$schemaRevision = $sws->getPageContentFetcher()->getPublishedRevision( $schemaTitle );
		if ( !$actor->authorizeRead( 'read', $schemaTitle ) ||
			$schemaRevision?->getContent( 'main', RevisionRecord::FOR_PUBLIC ) === null
		) {
			return self::SKIPPED;
		}
		$schema = $sws->getSchemaLookupFor( $actor )->getSchema( new SchemaName( $id->text ) );
		if ( $schema === null ) {
			return self::SKIPPED;
		}
		[ , $field, $option ] = FieldPageMetadata::match( $page->getDBkey(), $id, $schema ) ?? [ null, null, null ];
		$source = $parentText->getText();
		$text = FieldPageLabels::update( $source, $field, $option, $insert );
		if ( $text === $source ) {
			return self::UNCHANGED;
		}
		if ( !$apply ) {
			return self::PREVIEW;
		}
		$wikiPage = $services->getWikiPageFactory()->newFromID( $pageId );
		if ( $wikiPage === null || $wikiPage->getTitle()->getNamespace() !== SWSExtension::NS_FIELD ||
			$wikiPage->getTitle()->getDBkey() !== $page->getDBkey() || $services->getReadOnlyMode()->getReason() !== false
		) {
			return self::FAILED;
		}
		$updater = $wikiPage->newPageUpdater( $actor );
		if ( $updater->grabParentRevision()?->getId() !== $revision->getId() ||
			$sws->getPageContentFetcher()->getPublishedRevision( $schemaTitle )?->getId() !== $schemaRevision->getId()
		) {
			return self::FAILED;
		}
		$updater->setContent( 'main', new WikitextContent( $text ) );
		$updater->saveRevision(
			CommentStoreComment::newUnsavedComment( wfMessage( 'sws-field-labels-edit-summary' )->inContentLanguage()->text() ),
			EDIT_UPDATE
		);
		return $updater->wasSuccessful() ? self::CHANGED : self::FAILED;
	}
}
