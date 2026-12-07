<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\Application\FieldPages\FieldPageReference;
use AEWI\SWS\Domain\Identity\SchemaId;
use AEWI\SWS\Domain\Schema\SchemaName;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\SWSExtension;
use InvalidArgumentException;
use MediaWiki\Context\RequestContext;
use MediaWiki\Permissions\Authority;
use MediaWiki\Title\Title;

final class FieldPageLinks {

	/** @var array<string, array|null> */
	private array $cache = [];

	public function __construct( private readonly Authority $authority ) {
	}

	public function resolve( FieldPageReference $ref, ?string $configuredTarget ): ?array {
		$key = $ref->localPageKey() . ':' . $configuredTarget;
		if ( !array_key_exists( $key, $this->cache ) ) {
			$title = self::title( $ref, $configuredTarget );
			$this->cache[$key] = $title === null ? null : $this->link( $title, $ref );
		}
		return $this->cache[$key];
	}

	private function link( Title $title, FieldPageReference $ref ): ?array {
		if ( $title->getNamespace() !== SWSExtension::NS_FIELD ) {
			return [ 'page' => $title->getPrefixedText() ];
		}
		if ( !$this->authority->authorizeRead( 'read', $title ) ) {
			return null;
		}
		$link = [ 'page' => $title->getPrefixedText() ];
		if ( !$title->exists() ) {
			$link['create'] = [
				'swsfieldschema' => $ref->schema->text,
				'swsfieldkey' => $ref->field,
				'swsfieldoption' => $ref->option ?? '',
			];
		}
		return $link;
	}

	private static function title( FieldPageReference $ref, ?string $configuredTarget ): ?Title {
		if ( $ref->option !== null && $configuredTarget !== null ) {
			$title = Title::newFromText( $configuredTarget );
			// Retain Beta2 links to ordinary wiki pages. Pages under Field have a
			// single schema-scoped address, including when a legacy target exists.
			if ( $title !== null && !$title->isExternal() && $title->canExist() &&
				$title->getFragment() === '' && $title->getNamespace() !== SWSExtension::NS_FIELD
			) {
				return $title;
			}
		}
		return Title::makeTitleSafe( SWSExtension::NS_FIELD, $ref->localPageKey() );
	}

	public static function onEditFormPreloadText( string &$text, Title $title ): void {
		if ( $title->getNamespace() !== SWSExtension::NS_FIELD || $title->exists() || $text !== '' ) {
			return;
		}
		$context = RequestContext::getMain();
		$request = $context->getRequest();
		try {
			$id = new SchemaId( $request->getText( 'swsfieldschema' ) );
			$ref = new FieldPageReference(
				$id, $request->getText( 'swsfieldkey' ),
				( $option = $request->getText( 'swsfieldoption' ) ) === '' ? null : $option
			);
		} catch ( InvalidArgumentException ) {
			return;
		}
		$schema = SWSExtension::getInstance()->getSchemaLookupFor( $context->getAuthority() )
			->getSchema( new SchemaName( $id->text ) );
		$field = $schema === null ? null : $ref->fieldDefinition( $schema );
		if ( $field === null || ( $ref->option !== null && ( $field->getWikiLink()['values'] ?? true ) === false ) ) {
			return;
		}
		$target = $ref->option === null ? null : ( $field->getWikiLink()['optionTargets'][$ref->option] ?? null );
		$expected = self::title( $ref, $target );
		if ( $expected?->getPrefixedDBkey() === $title->getPrefixedDBkey() ) {
			$optionLabel = $ref->option !== null && $field instanceof SelectProperty
				? $field->getOption( $ref->option )?->getLabel() : null;
			$text = FieldPageLabels::update( $ref->preloadWikitext(), $field, $optionLabel, insert: true );
		}
	}
}
