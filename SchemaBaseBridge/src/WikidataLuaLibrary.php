<?php

declare( strict_types = 1 );
namespace SWSBaseBridge;

use MediaWiki\Extension\Scribunto\Engines\LuaCommon\LibraryBase;

final class WikidataLuaLibrary extends LibraryBase {
	public function register(): array {
		return $this->getEngine()->registerInterface(
			__DIR__ . '/mw.swsbase.wikidata.lua',
			[ 'registeredEntityId' => function (): array {
				$id = $this->getParser()->getOutput()->getPageProperty( 'unlinkedwikibase_id' );
				return [ is_string( $id ) && $id !== '' ? $id : null ];
			} ]
		);
	}
}
