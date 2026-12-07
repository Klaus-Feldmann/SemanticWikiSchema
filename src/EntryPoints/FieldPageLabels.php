<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\Domain\Schema\PropertyDefinition;

final class FieldPageLabels {

	private const START = '<!-- SWS field labels -->';
	private const END = '<!-- /SWS field labels -->';

	/** Replace the generated block, or insert it on a page selected for initial population. */
	public static function update(
		string $source, ?PropertyDefinition $field, ?string $option, bool $insert = false
	): string {
		$labels = $field === null ? [] : array_values( $field->getLabels() );
		if ( $option !== null ) {
			array_unshift( $labels, $option );
		}
		$labels = array_unique( array_filter( array_map( static fn ( string $label ): string =>
			trim( preg_replace( '/\s+/u', ' ', $label ) ?? $label ), $labels ), 'strlen' ) );
		$body = implode( '<br>', array_map( 'wfEscapeWikiText', $labels ) );
		$block = self::START . "\n" .
			( $body === '' ? '' : '<div class="ext-sws-field-page-labels">' . $body . "</div>\n" ) . self::END;

		$first = strpos( $source, self::START );
		$last = strpos( $source, self::END );
		if ( $first === false && $last === false ) {
			return $insert && $field !== null ? $block . "\n" . $source : $source;
		}
		if ( $first === false || $last === false || $last <= $first ||
			substr_count( $source, self::START ) !== 1 || substr_count( $source, self::END ) !== 1
		) {
			return $source;
		}
		return substr( $source, 0, $first ) . $block . substr( $source, $last + strlen( self::END ) );
	}
}
