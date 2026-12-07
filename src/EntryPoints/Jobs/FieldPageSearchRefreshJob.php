<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\Jobs;

use AEWI\SWS\Persistence\MediaWiki\FieldPageLabelStore;
use AEWI\SWS\Persistence\MediaWiki\Search\FieldPageSearchUpdate;
use Job;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;

/** Refreshes labels already stored on field pages using the schema editor's permissions. */
final class FieldPageSearchRefreshJob extends Job {

	public function __construct( Title $title, array $params ) {
		parent::__construct( 'swsFieldPageSearchRefresh', $title, $params );
		$this->removeDuplicates = true;
		$this->executionFlags |= self::JOB_NO_EXPLICIT_TRX_ROUND;
	}

	public function run(): bool {
		$actorId = (int)( $this->params['editor'] ?? 0 );
		if ( $actorId < 1 ) {
			// A pending job from Beta6 only requested a search refresh.
			return true;
		}
		$services = MediaWikiServices::getInstance();
		$actor = $services->getUserFactory()->newFromId( $actorId );
		if ( !$actor->isRegistered() || !$actor->authorizeRead( 'read', $this->title ) ) {
			return true;
		}
		$store = new FieldPageLabelStore();
		$failures = [];
		$ids = FieldPageSearchUpdate::pageIds( (int)$this->params['after'], $this->title->getText() );
		foreach ( $ids as $id ) {
			if ( $store->sync( $id, $actor ) === FieldPageLabelStore::FAILED ) {
				$failures[] = $id;
			}
		}
		if ( count( $ids ) === FieldPageSearchUpdate::BATCH_SIZE ) {
			$services->getJobQueueGroup()->push( new self( $this->title, [
				'after' => end( $ids ), 'editor' => $actorId, 'sourceRevision' => $this->params['sourceRevision'],
			] ) );
		}
		if ( $failures !== [] ) {
			$this->setLastError( 'Could not refresh stored labels on Field pages ' . implode( ', ', $failures ) );
			return false;
		}
		return true;
	}
}
