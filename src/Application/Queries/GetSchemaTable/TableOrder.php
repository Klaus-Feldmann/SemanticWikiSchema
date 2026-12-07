<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Application\Queries\GetSchemaTable;

use AEWI\SWS\Domain\HistoricalDate;
use AEWI\SWS\Domain\Schema\Property\DateProperty;
use AEWI\SWS\Domain\Schema\Property\DateTimeProperty;
use AEWI\SWS\Domain\Schema\Property\PageProperty;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\PropertyDefinition;
use AEWI\SWS\Domain\Value\NeoValue;
use Closure;
use Collator;

final readonly class TableOrder {

	private Collator $collator;

	public function __construct( string $language, private bool $descending ) {
		$this->collator = new Collator( $language );
	}

	public function compare( string|int|float|null $a, string|int|float|null $b, string $aId, string $bId ): int {
		if ( $a === null || $b === null ) {
			$comparison = ( $a === null ) <=> ( $b === null );
		} else {
			$comparison = ( is_int( $a ) || is_float( $a ) ) && ( is_int( $b ) || is_float( $b ) ) ?
				$a <=> $b : ( $this->collator->compare( (string)$a, (string)$b ) ?: 0 );
			if ( $this->descending ) {
				$comparison = -$comparison;
			}
		}
		return $comparison ?: ( strnatcmp( $aId, $bId ) ?: strcmp( $aId, $bId ) );
	}

	public static function fieldKey( PropertyDefinition $field, ?NeoValue $value, ?Closure $pageLabel ): string|int|float|null {
		if ( $value === null || $value->isEmpty() ) {
			return null;
		}
		$raw = $value->toScalars();
		$first = is_array( $raw ) && array_is_list( $raw ) ? ( $raw[0] ?? null ) : $raw;
		if ( is_bool( $first ) ) {
			return (int)$first;
		}
		if ( is_array( $first ) ) {
			$text = $first['text'] ?? $first['label'] ?? $first['url'] ?? $first['target'] ?? null;
			return is_string( $text ) ? $text : null;
		}
		if ( !is_string( $first ) ) {
			return is_int( $first ) || is_float( $first ) ? $first : null;
		}
		if ( $field instanceof SelectProperty ) {
			return $field->getOption( $first )?->getLabel() ?? $first;
		}
		if ( $field instanceof PageProperty ) {
			return $pageLabel === null ? $first : $pageLabel( $first );
		}
		if ( $field->getPropertyType() === 'historicalDate' ) {
			return HistoricalDate::parse( $first )?->bounds()['start'] ?? null;
		}
		if ( $field instanceof DateProperty ) {
			return DateProperty::parseStrictDate( $first )?->getTimestamp();
		}
		if ( $field instanceof DateTimeProperty ) {
			return DateTimeProperty::parseStrictDateTime( $first )?->getTimestamp();
		}
		return trim( $first ) === '' ? null : $first;
	}
}
