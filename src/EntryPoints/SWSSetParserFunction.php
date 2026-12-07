<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use MediaWiki\Html\Html;
use MediaWiki\Parser\Parser;

final class SWSSetParserFunction {

	public static function render( Parser $parser, string $assignment = '', string ...$flags ): string|array {
		[ $name, $value ] = array_pad( explode( '=', $assignment, 2 ), 2, null );
		$flags = array_map( 'trim', $flags );
		$pair = $value === null ? null : PageClassification::pair( $name, $value );
		if ( $value !== null && trim( $value ) === '' && trim( $name ) !== '' ) {
			return '';
		}
		if ( $pair === null || !in_array( $flags, [ [], [ 'show' ], [ 'show', 'nolink' ] ], true ) ) {
			return [ Html::element( 'span', [ 'class' => 'error' ], $parser->msg( 'sws-set-syntax' )->text() ),
				'isHTML' => true, 'noparse' => true ];
		}
		if ( $parser->getTitle()->canExist() && !$parser->getOptions()->isMessage() ) {
			PageClassification::record( $parser->getOutput(), $pair );
		}
		if ( $flags === [] ) {
			return '';
		}

		return [ PageClassification::render( $parser, $pair, null, $flags === [ 'show' ] ),
			'isHTML' => true, 'noparse' => true ];
	}
}
