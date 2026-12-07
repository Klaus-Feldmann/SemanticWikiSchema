<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Application\FieldPages;

use AEWI\SWS\Domain\Identity\SchemaId;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\PropertyDefinition;
use AEWI\SWS\Domain\Schema\Schema;
use InvalidArgumentException;

final readonly class FieldPageReference {

	public function __construct(
		public SchemaId $schema,
		public string $field,
		public ?string $option = null,
	) {
		if ( $field === '' || strlen( $field ) > 255 || ( $option !== null && ( $option === '' || strlen( $option ) > 255 ) ) ) {
			throw new InvalidArgumentException( 'Invalid field or option identifier' );
		}
	}

	public function fieldDefinition( Schema $schema ): ?PropertyDefinition {
		if ( $schema->getId()?->text !== $this->schema->text ) {
			return null;
		}
		$field = $schema->getAllProperties()->asMap()[$this->field] ?? null;
		if ( $this->option !== null && ( !( $field instanceof SelectProperty ) || $field->getOption( $this->option ) === null ) ) {
			return null;
		}
		return $field;
	}

	public function localPageKey(): string {
		$key = $this->schema->text . '-' . self::segment( $this->field );
		return $this->option === null ? $key : $key . '/' . self::segment( $this->option );
	}

	private static function segment( string $value ): string {
		// Native titles normalize spaces and underscores. Use a disjoint ASCII prefix
		// with a digest for identifiers that cannot be represented verbatim.
		return preg_match( '/^[A-Za-z0-9][A-Za-z0-9.-]{0,47}$/D', $value ) === 1 ?
			$value : '~' . hash( 'sha256', $value );
	}

	public function preloadWikitext(): string {
		$field = rawurlencode( $this->field );
		$source = $this->schema->text . '|' . $field;
		if ( $this->option === null ) {
			return '{{#sws_field:' . $source . "}}\n";
		}
		$option = rawurlencode( $this->option );
		return '{{#sws_field:' . $source . '|' . $option . "}}\n\n"
			. '{{#sws-table:' . $this->schema->text . '|filter=' . $field . '=' . $option . "|meta=id,label|sort=name}}\n";
	}
}
