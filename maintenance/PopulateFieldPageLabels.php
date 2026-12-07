<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Maintenance;

use AEWI\SWS\Persistence\MediaWiki\FieldPageLabelStore;
use AEWI\SWS\Persistence\MediaWiki\Search\FieldPageSearchUpdate;
use MediaWiki\Deferred\DeferredUpdates;
use MediaWiki\Maintenance\Maintenance;

$basePath = getenv( 'MW_INSTALL_PATH' ) !== false ? getenv( 'MW_INSTALL_PATH' ) : __DIR__ . '/../../..';
require_once $basePath . '/maintenance/Maintenance.php';

final class PopulateFieldPageLabels extends Maintenance {

	public function __construct() {
		parent::__construct();
		$this->requireExtension( 'SemanticWikiSchema' );
		$this->addDescription( 'Adds a generated label block to existing SWS field pages, using the specified editor.' );
		$this->addOption( 'user', 'Existing wiki account with edit rights on the field pages and read rights on their schemas.', true, true );
		$this->addOption( 'schema', 'Limit to field pages of a schema, for example S11.', false, true );
		$this->addOption( 'apply', 'Write revisions. The default is a preview.' );
	}

	public function execute(): void {
		$schema = $this->getOption( 'schema' );
		if ( $schema !== null && preg_match( '/^S[1-9][0-9]{0,17}$/D', $schema ) !== 1 ) {
			$this->fatalError( 'Invalid SWS schema ID.' );
		}
		$actor = $this->getServiceContainer()->getUserFactory()->newFromName( $this->getOption( 'user' ) );
		if ( $actor === null || !$actor->isRegistered() ) {
			$this->fatalError( 'Expected an existing wiki account.' );
		}
		$store = new FieldPageLabelStore();
		$after = 0;
		$counts = [
			FieldPageLabelStore::PREVIEW => 0, FieldPageLabelStore::CHANGED => 0, FieldPageLabelStore::UNCHANGED => 0,
			FieldPageLabelStore::SKIPPED => 0, FieldPageLabelStore::FAILED => 0,
		];
		do {
			$ids = FieldPageSearchUpdate::pageIds( $after, $schema );
			foreach ( $ids as $after ) {
				$result = $store->sync( $after, $actor, insert: true, apply: $this->hasOption( 'apply' ) );
				$counts[$result]++;
				if ( $result === FieldPageLabelStore::FAILED || $result === FieldPageLabelStore::SKIPPED ) {
					$this->output( "Field page $after: $result\n" );
				}
				DeferredUpdates::doUpdates();
			}
			$this->waitForReplication();
		} while ( count( $ids ) === FieldPageSearchUpdate::BATCH_SIZE );
		foreach ( $counts as $result => $count ) {
			$this->output( "$result: $count\n" );
		}
		if ( $counts[FieldPageLabelStore::FAILED] !== 0 ) {
			$this->fatalError( 'Some field pages could not be updated.' );
		}
	}
}

$maintClass = PopulateFieldPageLabels::class;
require_once RUN_MAINTENANCE_IF_MAIN;
