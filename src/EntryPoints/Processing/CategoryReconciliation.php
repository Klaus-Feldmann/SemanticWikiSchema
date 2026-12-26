<?php

declare( strict_types = 1 );
namespace AEWI\SWS\EntryPoints\Processing;

use MediaWiki\Deferred\LinksUpdate\CategoryLinksTable;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;

/** Verifies native category membership without writing any link table directly. */
final class CategoryReconciliation {
    private const MAX_ATTEMPTS = 2;
    /** @var array<int,self> Only within the synchronous worker's publication scope. */
    private static array $active = [];
    private ?array $stamp = null;
    private bool $observed = false;
    private array $evidence = [];

    /** Called after the existing LinksUpdate stamp guard accepts the actual native update. */
    public static function observe( Title $title, ParserOutput $output ): void {
        if ( self::$active === [] ) { return; }
        $active = self::$active[$title->getArticleID()] ?? null;
        if ( $active !== null && $active->stamp === $output->getExtensionData( ProcessingResult::STAMP ) ) {
            $active->observed = true;
        }
    }

    /** Category names are normalized through the same language-variant path as CategoryLinksTable. */
    private function expected( ParserOutput $output ): array {
        $converter = MediaWikiServices::getInstance()->getLanguageConverterFactory()->getLanguageConverter();
        $names = [];
        foreach ( $output->getCategoryNames() as $name ) {
            $target = Title::makeTitleSafe( NS_CATEGORY, $name );
            if ( $target === null ) { throw new ProcessingIncomplete( 'SWS category reconciliation: invalid parser category.' ); }
            $converter->findVariantLink( $name, $target, true );
            $names[] = $target->getDBkey();
        }
        return array_values( array_unique( $names ) );
    }

    private function stored( int $pageId ): array {
        $db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase( CategoryLinksTable::VIRTUAL_DOMAIN );
        return $db->newSelectQueryBuilder()->select( 'lt_title' )->from( 'categorylinks' )
            ->join( 'linktarget', null, 'lt_id = cl_target_id' )->where( [ 'cl_from' => $pageId, 'lt_namespace' => NS_CATEGORY ] )
            ->caller( __METHOD__ )->fetchFieldValues();
    }

    /** The caller reads only counts, never private category names or the processing signature. */
    public function evidence(): array { return $this->evidence; }

    /**
     * Native secondary update is synchronous through the worker's doSecondaryDataUpdates call.
     * LinksUpdateComplete can be deferred; use actual primary readback, not a notification as a proxy for storage.
     * Retry at most once for this worker, on the same still-current sealed output. Never enqueue recursively.
     */
    public function reconcile( ProcessingResult $result ): array {
        $id = $result->title->getArticleID();
        $services = MediaWikiServices::getInstance();
        if ( isset( self::$active[$id] ) ) { throw new ProcessingIncomplete( 'SWS category reconciliation: recursive update refused.' ); }
        $this->stamp = $result->stamp;
        $expected = $this->expected( $result->output );
        for ( $attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++ ) {
            $this->evidence = [ 'status' => 'unconfirmed', 'attempts' => $attempt, 'expectedCount' => count( $expected ),
                'storedCount' => null, 'missingCount' => null, 'extraCount' => null, 'nativeUpdateObserved' => false ];
            $result->assertCurrent();
            $this->observed = false;
            self::$active[$id] = $this;
            try {
                // Always start with a fresh WikiPage; a reused updater may carry an unrelated parse.
                $services->getWikiPageFactory()->newFromTitle( $result->title )->doSecondaryDataUpdates( [
                    'known-revision-output' => $result->output, 'known-revision-options' => $result->options,
                    'recursive' => false, 'causeAction' => 'semantic-sws-internal', 'causeAgent' => ProcessingIdentity::NAME
                ] );
            } finally {
                unset( self::$active[$id] );
            }
            $stored = $this->stored( $id );
            $result->assertCurrent();
            $missing = count( array_diff( $expected, $stored ) );
            $extra = count( array_diff( $stored, $expected ) );
            $matched = $missing === 0 && $extra === 0;
            $this->evidence = [ 'status' => !$this->observed ? 'update-not-observed' : ( $matched ? 'verified' : 'mismatch' ),
                'attempts' => $attempt, 'expectedCount' => count( $expected ), 'storedCount' => count( $stored ),
                'missingCount' => $missing, 'extraCount' => $extra, 'nativeUpdateObserved' => $this->observed ];
            if ( $this->observed && $matched ) { return $this->evidence; }
            LoggerFactory::getInstance( 'SWS' )->warning( 'Category reconciliation {status} for page {page}, revision {revision}, attempt {attempts}: missing {missingCount}, extra {extraCount}.',
                $this->evidence + [ 'page' => $id, 'revision' => $result->revision->getId() ] );
        }
        throw new ProcessingIncomplete( 'SemanticWikiSchema: category reconciliation failed after two native update attempts.' );
    }
}
