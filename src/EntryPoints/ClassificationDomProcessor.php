<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use MediaWiki\MediaWikiServices;
use Wikimedia\Parsoid\DOM\Element;
use Wikimedia\Parsoid\DOM\Node;
use Wikimedia\Parsoid\Ext\DOMDataUtils;
use Wikimedia\Parsoid\Ext\DOMProcessor;
use Wikimedia\Parsoid\Ext\ParsoidExtensionAPI;

final class ClassificationDomProcessor extends DOMProcessor {

	private const HREF = 'data-sws-classification-href';
	private const LABEL = 'data-sws-classification-label';

	public function wtPostprocess( ParsoidExtensionAPI $extApi, Node $root, array $options ): void {
		if ( !PageClassification::inlineEnabled() ) {
			return;
		}
		foreach ( $this->links( $root ) as $link ) {
			$dp = DOMDataUtils::getDataParsoidIfExists( $link );
			$source = $dp?->sa['href'] ?? null;
			if ( !is_string( $source ) || !str_contains( $source, '::' ) || $link->getAttribute( 'rel' ) !== 'mw:WikiLink' ) {
				continue;
			}
			[ $name, $value ] = explode( '::', $source, 2 );
			$pair = str_contains( $name, ':' ) ? null : PageClassification::pair( $name, $value );
			if ( $pair === null ) {
				continue;
			}
			PageClassification::record( $extApi->getMetadata(), $pair );
			$href = $link->getAttribute( 'href' );
			if ( $href !== null && $href !== '' ) {
				$link->setAttribute( self::HREF, $href );
			}
			$type = PageClassification::type( $extApi->getMetadata(), $pair[0] );
			$value = new ClassificationValue( $type, $pair[1] );
			$language = MediaWikiServices::getInstance()->getContentLanguage();
			$link->setAttribute( 'href', $value->url( $pair[0] ) ?? PageClassification::url( ...$pair ) );
			$link->removeAttribute( 'title' );
			$link->removeAttribute( 'class' );
			if ( $dp?->stx === 'simple' ) {
				$label = $value->label( $language );
				$link->textContent = $label;
				$link->setAttribute( self::LABEL, $label );
			}
		}
	}

	public function htmlPreprocess( ParsoidExtensionAPI $extApi, Element $root ): void {
		foreach ( $this->links( $root ) as $link ) {
			$href = $link->getAttribute( self::HREF );
			if ( $href === null || !str_starts_with( $href, './' ) ) {
				continue;
			}
			$dp = DOMDataUtils::getDataParsoidIfExists( $link );
			$source = $dp?->sa['href'] ?? null;
			if ( !is_string( $source ) || !str_contains( $source, '::' ) ) {
				continue;
			}
			$link->setAttribute( 'href', $href );
			$link->removeAttribute( self::HREF );
			if ( $dp?->stx === 'simple' ) {
				$label = $link->getAttribute( self::LABEL )
					?? ( PageClassification::pair( ...explode( '::', $source, 2 ) )[1] ?? null );
				$link->removeAttribute( self::LABEL );
				if ( $label !== null && $link->textContent === $label ) {
					$link->textContent = $source;
				}
			}
		}
	}

	/** @return iterable<Element> */
	private function links( Node $root ): iterable {
		for ( $node = $root->firstChild; $node !== null; $node = $node->nextSibling ) {
			if ( $node instanceof Element ) {
				if ( $node->localName === 'a' ) {
					yield $node;
				}
				yield from $this->links( $node );
			}
		}
	}
}
