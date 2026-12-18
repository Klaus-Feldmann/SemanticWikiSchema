<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\Parser;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\SpecialPage\SpecialPage;
use WeakMap;
use Wikimedia\Parsoid\Core\ContentMetadataCollector;

/** Wikitext classifications belong to the page whose parser output is published. */
final class PageClassification {

	public const PREFIX = 'sws-class-';
	public const REVISION = 'sws-class-revision';

	public static function inlineEnabled(): bool {
		$registry = ExtensionRegistry::getInstance();
		return !defined( 'SMW_VERSION' ) && !$registry->isLoaded( 'Semantic Media Wiki' ) && !$registry->isLoaded( 'Semantic MediaWiki' ) &&
			!$registry->isLoaded( 'SemanticMediaWiki' ) &&
			!MediaWikiServices::getInstance()->hasService( 'SMW.ParserDataFactory' );
	}

	public static function pair( string $name, string $value, bool $decodeEntities = true ): ?array {
		if ( $decodeEntities ) {
			$name = \MediaWiki\Parser\Sanitizer::decodeCharReferences( $name );
			$value = \MediaWiki\Parser\Sanitizer::decodeCharReferences( $value );
		}
		$name = \Normalizer::normalize( trim( $name ) );
		$value = \Normalizer::normalize( trim( $value ) );
		if ( $name === false || $name === '' || strlen( $name ) > 255 || $value === false || $value === '' ||
			strlen( $value ) > 4096 || preg_match( '/[\x00-\x1f\x7f]/', $name . $value )
		) {
			return null;
		}
		return [ $name, $value ];
	}

	public static function url( string $name, ?string $value = null, bool $canonical = false ): string {
		$title = SpecialPage::getTitleFor( 'SWSClassification' );
		$query = [ 'name' => $name ] + ( $value === null ? [] : [ 'value' => $value ] );
		return $canonical ? $title->getCanonicalURL( $query ) : $title->getLocalURL( $query );
	}

	/** Reuse the same datatype definitions for all values rendered by this parse. */
	public static function type( ContentMetadataCollector $output, string $name ): string {
		static $typesByOutput = new WeakMap();
		$typesByOutput[$output] ??= ( new ClassificationTypeStore() )->load();
		return $typesByOutput[$output][$name] ?? 'text';
	}

	public static function render( Parser $parser, array $pair, ?string $label = null, bool $link = true ): string {
		[ $name, $raw ] = $pair;
		$output = $parser->getOutput();
		$output->updateCacheExpiry( 600 );
		$type = self::type( $output, $name );
		$value = new ClassificationValue( $type, $raw );
		$language = $parser->getTargetLanguage();
		return $value->html( $language, $label ?? $value->label( $language ), $link ? $value->url( $name ) : null );
	}

	public static function property( string $name, string $value ): string {
		return self::PREFIX . sha1( json_encode( [ $name, $value ], JSON_THROW_ON_ERROR ) );
	}

	public static function record( ContentMetadataCollector $output, array $pair ): void {
		$output->setUnsortedPageProperty( self::property( ...$pair ), json_encode( $pair, JSON_THROW_ON_ERROR ) );
	}

	/** The LinksUpdate writes the index for a published revision, including template refreshes. */
	public static function onRevisionDataUpdates( $title, $renderedRevision, array &$updates ): void {
		foreach ( $updates as $update ) {
			if ( !$update instanceof \MediaWiki\Deferred\LinksUpdate\LinksUpdate ) {
				continue;
			}
			$output = $update->getParserOutput();
			foreach ( $output->getPageProperties() as $name => $value ) {
				if ( ( str_starts_with( $name, self::PREFIX ) && $name !== self::REVISION ) ||
					str_starts_with( $name, SWSSetNodeParserFunction::PREFIX ) ) {
					$output->setUnsortedPageProperty( self::REVISION, (string)$renderedRevision->getRevision()->getId() );
					break;
				}
			}
		}
	}

	public static function onInternalParseBeforeLinks( Parser $parser, string &$text, $stripState ): void {
		if ( !self::inlineEnabled() || !$parser->getTitle()->canExist() || $parser->getOptions()->isMessage() ) {
			return;
		}
		$text = preg_replace_callback(
			<<<'REGEX'
			~<(?:[^<>"']|"[^"]*"|'[^']*')*>(*SKIP)(*F)|\[\[([^][|<>:\x00-\x1f]+?)::([^][|<>\x00-\x1f]+)(?:\|([^][<>\x00-\x1f]*))?\]\]~u
			REGEX,
			static function ( array $match ) use ( $parser ): string {
				$pair = self::pair( $match[1], $match[2] );
				if ( $pair === null ) {
					return $match[0];
				}
				self::record( $parser->getOutput(), $pair );
				return self::render( $parser, $pair,
					isset( $match[3] ) ? \MediaWiki\Parser\Sanitizer::decodeCharReferences( $match[3] ) : null );
			},
			$text
		) ?? $text;
	}
}
