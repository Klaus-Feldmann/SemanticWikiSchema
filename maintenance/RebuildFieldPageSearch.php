<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Maintenance;

use AEWI\SWS\Persistence\MediaWiki\Search\FieldPageSearchUpdate;
use MediaWiki\Deferred\DeferredUpdates;
use MediaWiki\Maintenance\Maintenance;

$basePath = getenv( 'MW_INSTALL_PATH' ) !== false ? getenv( 'MW_INSTALL_PATH' ) : __DIR__ . '/../../..';
require_once $basePath . '/maintenance/Maintenance.php';

final class RebuildFieldPageSearch extends Maintenance {

	public function __construct() {
		parent::__construct();
		$this->requireExtension( 'SemanticWikiSchema' );
		$this->addDescription( 'Refreshes the MediaWiki search index for existing SWS field pages.' );
		$this->addOption( 'schema', 'Limit to field pages of a schema, for example S11.', false, true );
	}

	public function execute(): void {
		$schema = $this->getOption( 'schema' );
		if ( $schema !== null && preg_match( '/^S[1-9][0-9]{0,17}$/D', $schema ) !== 1 ) {
			$this->fatalError( 'Invalid SWS schema ID.' );
		}
		$after = 0;
		$count = 0;
		do {
			$ids = FieldPageSearchUpdate::pageIds( $after, $schema );
			foreach ( $ids as $after ) {
				FieldPageSearchUpdate::update( $after );
				DeferredUpdates::doUpdates();
				$count++;
			}
			$this->waitForReplication();
		} while ( count( $ids ) === FieldPageSearchUpdate::BATCH_SIZE );
		$this->output( "Search refreshed or queued for $count field pages.\n" );
	}
}

$maintClass = RebuildFieldPageSearch::class;
require_once RUN_MAINTENANCE_IF_MAIN;
