<?php

declare( strict_types = 1 );
namespace SWSBaseBridge;

use AEWI\SWS\EntryPoints\ParserAuthority;
use AEWI\SWS\Infrastructure\ParserPageDependencyRecorder;
use MediaWiki\Extension\Scribunto\Engines\LuaCommon\LibraryBase;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;
use MediaWiki\WikiMap\WikiMap;
use Throwable;

final class WikibaseFallbackLuaLibrary extends LibraryBase {
	public function register(): array {
		return $this->getEngine()->registerInterface( __DIR__ . '/mw.wikibase.fallback.lua', [
			'getEntityIdForTitle' => [ $this, 'getEntityIdForTitle' ],
			'canReadLocalTitle' => function ( string $name ): array {
				$title = $this->readableLocalTitle( $name );
				if ( $title ) {
					( new ParserPageDependencyRecorder( $this->getParser() ) )->recordDependencyOn( $title );
				}
				return [ $title !== null ];
			},
			'getGlobalSiteId' => static fn (): array => [ WikiMap::getCurrentWikiId() ],
			'notePending' => function (): array {
				$this->getParser()->getOutput()->updateCacheExpiry( 60 );
				return [];
			},
		] );
	}

	public function getEntityIdForTitle( string $name, ?string $site = null ): array {
		$parser = $this->getParser();
		if ( $site === null || $site === WikiMap::getCurrentWikiId() ) {
			$title = $this->readableLocalTitle( $name );
			if ( $title === null ) {
				return [ null ];
			}
			$id = $parser->getTitle()?->isSamePageAs( $title )
				? $parser->getOutput()->getPageProperty( 'unlinkedwikibase_id' )
				: null;
			if ( $id === null && $parser->incrementExpensiveFunctionCount() ) {
				( new ParserPageDependencyRecorder( $parser ) )->recordDependencyOn( $title );
				$props = MediaWikiServices::getInstance()->getPageProps()->getProperties( $title, 'unlinkedwikibase_id' );
				$id = $props[$title->getArticleID()] ?? null;
			}
			return [ self::itemId( $id ) ];
		}

		if ( preg_match( '/\A[a-z0-9_-]+\z/', $site ) !== 1 || $name === '' ||
			strpbrk( $name, "|#\r\n" ) !== false || !$parser->incrementExpensiveFunctionCount()
		) {
			return [ null ];
		}
		try {
			$data = UnlinkedWikibaseProvider::get()->getApiResult( [
				'action' => 'wbgetentities',
				'format' => 'json',
				'sites' => $site,
				'titles' => $name,
				'props' => 'info',
				'normalize' => 1,
			], 86400 );
		} catch ( Throwable $error ) {
			wfDebugLog( 'SchemaBaseBridge', $error->getMessage() );
			$data = [];
		}
		if ( empty( $data['success'] ) || !is_array( $data['entities'] ?? null ) || $data['entities'] === [] ) {
			$parser->getOutput()->updateCacheExpiry( 60 );
			return [ null ];
		}
		$entities = $data['entities'];
		$entity = reset( $entities );
		return [ count( $entities ) === 1 && is_array( $entity ) && !array_key_exists( 'missing', $entity )
			? self::itemId( $entity['id'] ?? null )
			: null ];
	}

	private function readableLocalTitle( string $name ): ?Title {
		$title = Title::newFromText( $name );
		return $title && $title->canExist() && !$title->isExternal() && $title->getFragment() === '' &&
			ParserAuthority::of( $this->getParser() )->authorizeRead( 'read', $title ) ? $title : null;
	}

	private static function itemId( mixed $id ): ?string {
		return is_string( $id ) && preg_match( '/\AQ[1-9][0-9]*\z/', $id ) === 1 ? $id : null;
	}
}
