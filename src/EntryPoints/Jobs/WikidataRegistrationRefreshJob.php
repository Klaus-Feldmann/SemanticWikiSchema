<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\Jobs;

use AEWI\SWS\EntryPoints\Processing\InternalPageProcessor;
use AEWI\SWS\EntryPoints\Processing\ProcessingResult;
use Job;
use MediaWiki\Extension\UnlinkedWikibase\Wikibase;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;
use Wikimedia\Rdbms\IDBAccessObject;
use Throwable;

/**
 * Completes the registration when UnlinkedWikibase returned a cache miss during a page update.
 * Its fetch job warms the cache, but does not refresh the original page's secondary data.
 */
final class WikidataRegistrationRefreshJob extends Job {

	private const TYPE = 'swsWikidataRegistrationRefresh';
	private const PROVIDER = 'UnlinkedWikibase.Wikibase';
	private const LOOKUPS = 'aewi-wikidata-title-results';

	public function __construct( Title $title, array $params ) {
		parent::__construct( self::TYPE, $title, $params );
		$this->removeDuplicates = true;
		$this->executionFlags |= self::JOB_NO_EXPLICIT_TRX_ROUND;
	}

	/** @return list<string> */
	public static function pendingTitles( ParserOutput $output ): array {
		$lookups = $output->getExtensionData( self::LOOKUPS );
		if ( $output->getPageProperty( 'unlinkedwikibase_id' ) || !is_array( $lookups ) ) {
			return [];
		}

		$titles = [];
		foreach ( $lookups as $title => $answer ) {
			if ( $answer === [] && (string)$title !== '' ) {
				$titles[] = (string)$title;
			}
		}
		sort( $titles, SORT_STRING );
		return $titles;
	}

	public static function queueIfPending( ProcessingResult $result ): void {
		$titles = self::pendingTitles( $result->output );
		if ( $titles === [] ) {
			return;
		}

		$services = MediaWikiServices::getInstance();
		if ( !$services->hasService( self::PROVIDER ) ) {
			return;
		}
		try {
			$services->getJobQueueGroup()->lazyPush( new self( $result->title, [
				'pageId' => $result->revision->getPageId(),
				'revisionId' => $result->revision->getId(),
				'titles' => $titles,
			] ) );
		} catch ( Throwable $error ) {
			LoggerFactory::getInstance( 'SWS' )->warning( 'Could not queue Wikidata registration refresh',
				[ 'exception' => $error ] );
		}
	}

	public function run(): bool {
		$services = MediaWikiServices::getInstance();
		if ( !$services->hasService( self::PROVIDER ) || !$this->isCurrent() ) {
			return true;
		}

		try {
			$provider = $services->getService( self::PROVIDER );
			if ( $provider->canCache() && !$this->warmLookupCache( $provider ) ) {
				$this->setLastError( 'Wikidata title lookup is temporarily unavailable.' );
				return false;
			}
			if ( !$this->isCurrent() ) {
				return true;
			}

			$completed = ( new InternalPageProcessor() )->refresh( $this->title, wikidataFollowUp: true );
			if ( !$completed ) {
				$this->setLastError( 'Wikidata title lookup is still pending.' );
			}
			return $completed;
		} catch ( Throwable $error ) {
			$this->setLastError( $error->getMessage() );
			LoggerFactory::getInstance( 'SWS' )->warning( 'Wikidata registration refresh failed',
				[ 'exception' => $error ] );
			return false;
		}
	}

	private function isCurrent(): bool {
		$revision = MediaWikiServices::getInstance()->getRevisionLookup()
			->getRevisionByTitle( $this->title, 0, IDBAccessObject::READ_LATEST );
		return $revision && $revision->getPageId() === $this->params['pageId'] &&
			$revision->getId() === $this->params['revisionId'];
	}

	private function warmLookupCache( Wikibase $provider ): bool {
		// Match the title lookup in AewiWikidataRegistrierung.php and the cache keys in
		// UnlinkedWikibase. Jobs may run out of order on different queues.
		$config = MediaWikiServices::getInstance()->getMainConfig();
		$baseUrl = rtrim( $config->get( 'UnlinkedWikibaseBaseUrl' ), '/' );
		if ( str_ends_with( $baseUrl, '/wiki' ) ) {
			$baseUrl = substr( $baseUrl, 0, -strlen( '/wiki' ) );
		}
		$cache = $provider->getCache();

		foreach ( $this->params['titles'] as $title ) {
			$url = $baseUrl . '/w/api.php?' . http_build_query( [
				'action' => 'wbgetentities',
				'format' => 'json',
				'sites' => 'dewiki',
				'titles' => $title,
				'props' => 'info',
				'normalize' => 1,
			] );
			$key = $provider->makeCacheKey( $url );
			if ( $cache->get( $key ) ) {
				continue;
			}

			$response = $provider->fetchWithoutCache( $url );
			if ( !isset( $response['success'], $response['entities'] ) || !$response['success'] ) {
				return false;
			}
			if ( !$cache->set( $key, $response ) ) {
				return false;
			}
			$cache->set( $provider->makeCacheKey( $url, 'refreshed' ), wfTimestamp() );
		}
		return true;
	}
}
