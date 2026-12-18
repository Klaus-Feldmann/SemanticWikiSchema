<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use MediaWiki\Html\Html;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\Sanitizer;

/** Selects an already independently recorded classification as a fallback node label. */
final class SWSSetNodeParserFunction {
	public const PREFIX = 'sws-node-key-';

	public static function render( Parser $parser, string $key = '', string ...$extra ): string|array {
		$key = \Normalizer::normalize( trim( Sanitizer::decodeCharReferences( $key ) ) );
		if ( $key === false || $key === '' || strlen( $key ) > 255 || $extra !== [] ||
			preg_match( '/[\x00-\x1f\x7f=]/', $key ) ) {
			return [ Html::element( 'span', [ 'class' => 'error' ], $parser->msg( 'sws-set-node-syntax' )->text() ),
				'isHTML' => true, 'noparse' => true ];
		}
		if ( $parser->getTitle()->canExist() && !$parser->getOptions()->isMessage() ) {
			// Use one page property per distinct key, so ambiguous declarations can be
			// detected instead of silently choosing a field based on expansion order.
			$parser->getOutput()->setUnsortedPageProperty( self::PREFIX . sha1( $key ), $key );
		}
		return '';
	}
}
