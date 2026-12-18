<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\Application\FieldPages\FieldPageReference;
use AEWI\SWS\Application\Source\SourceDataMode;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Schema\NodeFieldEligibility;
use AEWI\SWS\EntryPoints\Source\PublishedSubjectsLookup;
use AEWI\SWS\Persistence\MediaWiki\SubjectSlotPages;
use AEWI\SWS\SWSExtension;
use MediaWiki\Context\DerivativeContext;
use MediaWiki\Context\RequestContext;
use MediaWiki\MediaWikiServices;
use MediaWiki\Permissions\Authority;
use MediaWiki\Title\Title;

/** Optional Class hook, independently registered; no dependency on Class PHP types. */
final class ClassNodeSupplements {
	public static function onClassNodeSupplements( array $titles, Authority $authority, array &$values, float $deadline ): bool {
		if ( !$titles ) { return true; }
		$context = new DerivativeContext( RequestContext::getMain() );
		$context->setAuthority( $authority );
		$published = new PublishedSubjectsLookup( $context );
		$effective = new EffectiveFieldLookup( $context, published: $published );
		$resolver = SWSExtension::getInstance()->getSchemaResolverFor( $authority );
		$db = MediaWikiServices::getInstance()->getConnectionProvider()->getPrimaryDatabase();
		$links = new FieldPageLinks( $authority );
		$schemaCache = [];
		// One batch identifies pages that may hold an entity. Avoid reading all
		// ordinary classification-only pages or parsing any page wikitext.
		$entityPages = SubjectSlotPages::newQuery( $db )->andWhere( [ 'page_id' => array_keys( $titles ) ] )
			->caller( __METHOD__ )->fetchFieldValues();
		foreach ( $entityPages as $id ) {
			if ( microtime( true ) >= $deadline ) { return false; }
			$id = (int)$id;
			if ( isset( $values[$id] ) ) { continue; }
			try {
				$subject = $published->page( $titles[$id] )->getMainSubject();
				if ( $subject === null || !$subject->getSchemaReference()->isLocal() ) { continue; }
				$ref = $subject->getSchemaReference();
				$key = json_encode( $ref->toJson(), JSON_THROW_ON_ERROR );
				if ( !array_key_exists( $key, $schemaCache ) ) { $schemaCache[$key] = $resolver->getSchema( $ref ); }
				$schema = $schemaCache[$key];
				$field = $schema?->getNodeField();
				if ( $schema === null || $field === null || !$schema->hasProperty( $field ) ) { continue; }
				$definition = $schema->getProperty( $field );
				if ( !NodeFieldEligibility::isTypeEligible( $definition->getPropertyType() ) ) { continue; }
				// Stored-source mode has no external retrieval. In cache mode use only
				// local values, never start per-node remote requests.
				$data = $effective->read( $titles[$id], [ 'field' => $field,
					'origin' => SourceDataMode::usesStore() ? 'all' : 'own' ] );
				$parts = [];
				foreach ( $data['fields'][0]['values'] ?? [] as $part ) {
					$entry = self::format( $part, $schema, $field, $links, $authority );
					if ( $entry !== null ) { $parts[] = $entry; }
				}
				if ( $parts ) { $values[$id] = $parts; }
			} catch ( \RuntimeException | \InvalidArgumentException $e ) {
				// A denied/unavailable published entity is never exposed. The independent
				// page fallback below is itself authorized against the published revision.
				continue;
			}
		}
		// The schema field wins. Consult direct fallback selectors only for remaining nodes.
		$fallbacks = ( new ClassificationLookup() )->nodeValues( array_keys( array_diff_key( $titles, $values ) ), $authority, $deadline );
		$values += $fallbacks;
		return microtime( true ) < $deadline;
	}

	private static function format( array $part, Schema $schema, string $key, FieldPageLinks $links, Authority $authority ): ?array {
		$text = $part['value'] ?? null;
		if ( !is_string( $text ) || trim( $text ) === '' ) { return null; }
		$field = $schema->getProperty( $key );
		$type = $field->getPropertyType();
		$url = null;
		if ( $type === 'page' ) {
			$target = Title::newFromText( $text );
			if ( !$target || $target->isExternal() || !$authority->authorizeRead( 'read', $target ) ) { return null; }
			$text = $target->getText();
			$url = $target->getLocalURL();
		} elseif ( $type === 'url' ) {
			$url = $part['metadata']['urlEntry']['url'] ?? $text;
			$text = ( $part['metadata']['urlEntry']['label'] ?? '' ) ?: $text;
		} elseif ( $type === 'text' ) {
			$settings = $field->getWikiLink() ?? [];
			if ( ( $settings['values'] ?? true ) ) {
				$origin = $part['origin'] ?? 'own';
				if ( in_array( $origin, [ 'own', 'schema' ], true ) || ( $settings['externalTarget'] ?? 'source' ) === 'local' ) {
					$namespace = trim( $settings['namespace'] ?? '' );
					$targetText = ( $namespace === '' ? '' : $namespace . ':' ) . trim( $text );
					$target = Title::newFromText( $targetText );
					if ( $target && !$target->isExternal() && $authority->authorizeRead( 'read', $target ) ) {
						$url = $target->getLocalURL();
					}
				} elseif ( ( $part['metadata']['kind'] ?? null ) === 'entity' ) {
					$sourceUrl = $part['metadata']['url'] ?? null;
					if ( is_string( $sourceUrl ) && preg_match( '~^https?://~i', $sourceUrl ) && filter_var( $sourceUrl, FILTER_VALIDATE_URL ) ) {
						$url = $sourceUrl;
					}
				}
			}
		} elseif ( $field instanceof SelectProperty && $schema->getId() !== null ) {
			$raw = $part['metadata']['raw'] ?? null;
			$option = is_string( $raw ) ? $field->getOption( $raw ) : null;
			if ( $option && ( $field->getWikiLink()['values'] ?? true ) ) {
				$settings = $field->getWikiLink();
				$link = $links->resolve( new FieldPageReference( $schema->getId(), $key, $raw ), $settings['optionTargets'][$raw] ?? null );
				$target = isset( $link['page'] ) ? Title::newFromText( $link['page'] ) : null;
				if ( $target && $authority->authorizeRead( 'read', $target ) ) {
					$url = $target->getLocalURL( $link['create'] ?? [] );
				}
			}
		}
		return [ 'text' => $text, 'url' => $url ];
	}
}
