<?php

declare( strict_types = 1 );
namespace AEWI\SWS\EntryPoints\Source;

use MediaWiki\Context\IContextSource;
use MediaWiki\Title\Title;
use AEWI\SWS\Application\PageDependencyRecorder;
use AEWI\SWS\Application\Source\{ SourceDataMode, StoredSourceValues };
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Subject\Subject;

/** Shared source contract for direct readers. No retrieval in store mode. */
final class SourceFieldLookup {
	public static function read( IContextSource $context, Title $title, Subject $subject, Schema $schema,
		string $language, ?PageDependencyRecorder $dependencies = null, ?PublishedSubjectsLookup $published = null ): array {
		$dependencies?->recordDependencyOn( $title );
		$dependencies?->recordDependencyOnSchema( $subject->getSchemaReference() );
		if ( SourceDataMode::usesStore() ) {
			if ( \AEWI\SWS\Integration\WikiBase\IntegrationHooks::available() ) {
				return ( new \AEWI\SWS\Integration\WikiBase\StoredSourceLookup( $context, $published ) )->fields( $title,
					[ 'subject' => $subject->id->text, 'language' => $language ], $dependencies, $subject, $schema );
			}
			// A disabled optional bridge cannot revalidate local Wikibase permissions.
			$data = StoredSourceValues::read( $subject, $schema, $language, $title->getArticleID() );
			foreach ( $data['fields'] as &$field ) {
				if ( $field['source'] === 'wikibase-local' ) {
					$field = [ 'name' => $field['name'], 'source' => $field['source'], 'propertyId' => $field['propertyId'],
						'propertyType' => $field['propertyType'], 'status' => 'unavailable', 'sourceStatus' => 'unavailable',
						'reason' => 'source-bridge-unavailable', 'values' => [], 'storageMode' => 'store', 'recorded' => false ];
				}
			}
			return $data;
		}
		if ( !\AEWI\SWS\Integration\WikiBase\IntegrationHooks::available() ) {
			throw new \RuntimeException( 'SWS source bridge unavailable' );
		}
		return ( new \AEWI\SWS\Integration\WikiBase\ExternalValuesLookup( $context ) )->read( $title,
			[ 'pageid' => $title->getArticleID(), 'subject' => $subject->id->text, 'language' => $language, 'presentation' => false ],
			$dependencies, $subject );
	}
}
