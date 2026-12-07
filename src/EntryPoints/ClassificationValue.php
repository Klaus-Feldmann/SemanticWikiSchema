<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\Domain\PropertyType\Types\LocalPageTitle;
use AEWI\SWS\Domain\PropertyType\Types\UrlType;
use AEWI\SWS\Domain\Schema\Property\DateProperty;
use MediaWiki\Html\Html;
use MediaWiki\Language\Language;
use MediaWiki\Title\Title;

final class ClassificationValue {

	public const TYPES = [ 'text', 'page', 'number', 'date', 'boolean', 'url' ];

	public readonly string|int|float|null $sortKey;
	private readonly ?string $target;

	public function __construct( private readonly string $type, private readonly string $raw ) {
		$this->sortKey = match ( $type ) {
			'page' => LocalPageTitle::normalize( $raw ),
			'number' => self::number( $raw ),
			'date' => DateProperty::parseStrictDate( $raw ) === null ? null : $raw,
			'boolean' => match ( strtolower( $raw ) ) {
				'0', 'false', 'nein', 'no' => 0,
				'1', 'true', 'ja', 'yes' => 1,
				default => null,
			},
			'url' => preg_match( '@' . UrlType::URL_PATTERN . '@D', $raw ) === 1 ? $raw : null,
			default => $raw,
		};
		$this->target = match ( $type ) {
			'page' => $this->sortKey === null ? null : Title::newFromText( $this->sortKey )->getCanonicalURL(),
			'url' => $this->sortKey === null ? null : ( preg_match( '~^https?://~i', $raw ) ? $raw : 'https://' . $raw ),
			default => null,
		};
	}

	private static function number( string $raw ): int|float|null {
		if ( !is_numeric( $raw ) ) {
			return null;
		}
		$number = $raw + 0;
		return is_finite( $number ) ? $number : null;
	}

	public static function compare( self $left, self $right, bool $descending = false ): int {
		if ( $left->sortKey === null || $right->sortKey === null ) {
			return ( $left->sortKey === null ) <=> ( $right->sortKey === null )
				?: strnatcasecmp( $left->raw, $right->raw );
		}
		$result = is_string( $left->sortKey ) ? strnatcasecmp( $left->sortKey, $right->sortKey )
			: $left->sortKey <=> $right->sortKey;
		return $descending ? -$result : $result;
	}

	public function label( Language $language ): string {
		if ( $this->sortKey === null ) {
			return $this->raw;
		}
		return match ( $this->type ) {
			'number' => $language->formatNum( $this->sortKey ),
			'date' => $language->date( $this->raw . 'T00:00:00Z' ),
			'boolean' => wfMessage( $this->sortKey === 1 ? 'sws-boolean-true' : 'sws-boolean-false' )->inLanguage( $language )->text(),
			default => $this->raw,
		};
	}

	public function url( string $name, bool $canonical = false ): ?string {
		return $this->sortKey === null ? null : ( $this->target ?? PageClassification::url( $name, $this->raw, $canonical ) );
	}

	public function html( Language $language, string $label, ?string $url ): string {
		if ( $this->sortKey === null ) {
			return Html::element( 'span', [], $label ) . ' ' . Html::element( 'small', [],
				wfMessage( 'sws-classifications-bad-value' )->inLanguage( $language )->text() );
		}
		return $url === null ? htmlspecialchars( $label ) : Html::element( 'a', [ 'href' => $url ], $label );
	}
}
