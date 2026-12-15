<?php

declare( strict_types = 1 );
namespace SWSBaseBridge;

use AEWI\SWS\EntryPoints\SWSRegistrar;
use MediaWiki\Parser\Parser;
use MediaWiki\Registration\ExtensionRegistry;

final class Hooks {
	public static function onExtensionTypes( array &$types ): void {
		$types['wikibase'] ??= wfMessage( 'swsbasebridge-version-group-wikibase' )->text();
	}

	public static function onSWSRegistration( SWSRegistrar $registrar ): void {
		$registrar->addPagePropertyProvider( new WikidataPagePropertyProvider() );
	}
	public static function onScribuntoExternalLibraries( string $engine, array &$libraries ): bool {
		if ( $engine === 'lua' && \AEWI\SWS\SWSExtension::getInstance()->isLuaEnabled() ) {
			$libraries['mw.swsbase'] = ScribuntoLuaLibrary::class;
			$libraries['mw.swsbase.wikidata'] = WikidataLuaLibrary::class;
			if ( !ExtensionRegistry::getInstance()->isLoaded( 'WikibaseClient' ) ) {
				$libraries['mw.wikibase'] ??= WikibaseFallbackLuaLibrary::class;
			}
		}
		return true;
	}

	public static function onParserFirstCallInit( Parser $parser ): void {
		$parser->setFunctionHook( 'sws_wikidata', [ WikidataRegistration::class, 'render' ] );
	}

	public static function onGetDoubleUnderscoreIDs( array &$ids ): void {
		if ( !ExtensionRegistry::getInstance()->isLoaded( 'WikibaseClient' ) ) {
			$ids[] = 'swsExpectedUnconnectedPage';
		}
	}

	public static function onBeforePageDisplay( \MediaWiki\Output\OutputPage $out ): void {
		$out->addJsConfigVars( 'wgSWSCompleteExport', true );
		WikidataRegistration::linkInfoActionLabel( $out );
	}
}
