<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Domain\Schema;

/** Shared between schema validation and Class node supplement retrieval. */
final class NodeFieldEligibility {

	public static function isTypeEligible( string $type ): bool {
		return !in_array( $type, [ 'wikitext', 'image', 'relation', 'wikitextValue' ], true );
	}

	public static function isSelectionValid( array $schema ): bool {
		if ( !isset( $schema['nodeField'] ) ) {
			return true;
		}
		$key = $schema['nodeField'];
		$type = is_string( $key ) ? ( $schema['propertyDefinitions'][$key]['type'] ?? null ) : null;
		return is_string( $type ) && self::isTypeEligible( $type );
	}
}
