<?php

declare( strict_types = 1 );
namespace SWSBaseBridge;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\Parser;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\Title\Title;
use Throwable;

/** Publishes a local page-to-Wikidata association through UnlinkedWikibase. */
final class WikidataRegistration {
	public static function render(
		Parser $parser, string $id = '', string $wikipediaTitle = '', string $automatic = '1', string $missingCategory = ''
	): string {
		$title = $parser->getTitle();
		if ( !$title || $title->getNamespace() < 0 || $title->isRedirect() ) {
			return '';
		}

		$id = trim( $id );
		$wikipediaTitle = trim( $wikipediaTitle );
		$explicit = $id !== '' || $wikipediaTitle !== '';
		$config = MediaWikiServices::getInstance()->getMainConfig();
		$allowed = $explicit
			? ( $config->get( 'SWSBaseBridgeWikidataExplicitNamespaces' ) ?? $GLOBALS['wgAewiWikidataExplicitNamespaces'] ?? null )
			: ( $config->get( 'SWSBaseBridgeWikidataAutoNamespaces' ) ?? $GLOBALS['wgAewiWikidataAutoNamespaces'] ?? [ NS_MAIN ] );
		if ( $allowed !== null && !in_array( $title->getNamespace(), $allowed, true ) ) {
			return '';
		}
		if ( $id === '' && trim( $automatic ) === '0' ) {
			return '';
		}
		if ( $id !== '' && !self::isItemId( $id ) ) {
			return self::notice( 'invalid-id' );
		}
		if ( !ExtensionRegistry::getInstance()->isLoaded( 'UnlinkedWikibase' ) ) {
			return self::notice( 'unavailable' );
		}

		$output = $parser->getOutput();
		$existing = $output->getPageProperty( 'unlinkedwikibase_id' );
		if ( $existing ) {
			return $id !== '' && $id !== $existing
				? self::notice( 'conflicting-id' )
				: self::annotateSmw( $parser );
		}

		if ( $id === '' ) {
			$wikipediaTitle = str_replace( '_', ' ', $wikipediaTitle ?: $title->getPrefixedText() );
			if ( strpbrk( $wikipediaTitle, "|#\r\n" ) !== false ) {
				return self::notice( 'invalid-title' );
			}
			if ( !$parser->incrementExpensiveFunctionCount() ) {
				return self::notice( 'limit' );
			}

			$data = self::lookupTitle( $parser, $wikipediaTitle );
			if ( isset( $data['error'] ) ) {
				$output->updateCacheExpiry( 60 );
				return self::notice( 'api-error' );
			}
			if ( empty( $data['success'] ) || empty( $data['entities'] ) || !is_array( $data['entities'] ) ) {
				$output->updateCacheExpiry( 60 );
				return self::notice( 'pending' );
			}

			$ids = [];
			$missing = false;
			foreach ( $data['entities'] as $entity ) {
				if ( !is_array( $entity ) ) {
					continue;
				}
				if ( array_key_exists( 'missing', $entity ) ) {
					$missing = true;
				} elseif ( self::isItemId( $entity['id'] ?? null ) ) {
					$ids[$entity['id']] = true;
				}
			}
			if ( $ids === [] && $missing ) {
				$missingCategory = trim( $missingCategory );
				$category = $missingCategory === '' ? null : Title::makeTitleSafe( NS_CATEGORY, $missingCategory );
				$markup = $category && !$category->isExternal() && $category->getFragment() === ''
					? '[[' . $category->getPrefixedText() . ']]'
					: '';
				return self::notice( 'missing' ) . $markup;
			}
			if ( count( $ids ) !== 1 ) {
				$output->updateCacheExpiry( 60 );
				return self::notice( 'ambiguous' );
			}
			$id = array_key_first( $ids );
		}

		$result = $parser->recursiveTagParse( '{{#unlinkedwikibase:id=' . $id . '}}' );
		return $result . self::annotateSmw( $parser );
	}

	private static function lookupTitle( Parser $parser, string $title ): array {
		$output = $parser->getOutput();
		// Also read by WikidataRegistrationRefreshJob after a cache miss.
		$key = 'aewi-wikidata-title-results';
		$lookups = $output->getExtensionData( $key ) ?? [];
		if ( !array_key_exists( $title, $lookups ) ) {
			try {
				$lookups[$title] = UnlinkedWikibaseProvider::get()->getApiResult( [
					'action' => 'wbgetentities',
					'format' => 'json',
					'sites' => 'dewiki',
					'titles' => $title,
					'props' => 'info',
					'normalize' => 1,
				], 86400 );
			} catch ( Throwable $error ) {
				wfDebugLog( 'SchemaBaseBridge', $error->getMessage() );
				$lookups[$title] = [];
			}
			$output->setExtensionData( $key, $lookups );
		}
		return $lookups[$title];
	}

	private static function isItemId( mixed $id ): bool {
		return is_string( $id ) && preg_match( '/\AQ[1-9][0-9]*\z/', $id ) === 1;
	}

	private static function notice( string $message ): string {
		return Html::element( 'span', [ 'class' => 'aewi-wikidata-status' ],
			wfMessage( 'swsbasebridge-wikidata-registration-notice',
				wfMessage( 'swsbasebridge-wikidata-registration-' . $message )->text() )->text() );
	}

	private static function annotateSmw( Parser $parser ): string {
		if ( !ExtensionRegistry::getInstance()->isLoaded( 'SemanticMediaWiki' ) ) {
			return '';
		}
		$property = trim( (string)( $GLOBALS['wgAewiWikidataSmwProperty'] ?? 'Wikidata-ID' ) );
		$id = $parser->getOutput()->getPageProperty( 'unlinkedwikibase_id' );
		if ( $property === '' || !self::isItemId( $id ) ) {
			return '';
		}
		if ( strpbrk( $property, "|{}[]<>#=\r\n" ) !== false || str_contains( $property, '::' ) ) {
			return self::notice( 'invalid-smw-property' );
		}
		return $parser->recursiveTagParse( '{{#set:' . $property . '=' . $id . '}}' );
	}

	public static function linkInfoActionLabel( OutputPage $out ): void {
		if ( $out->getRequest()->getVal( 'action' ) !== 'info' ) {
			return;
		}
		$html = $out->getHTML();
		if ( !str_contains( $html, 'mw-unlinkedwikibase-infoaction-label' ) ) {
			return;
		}
		$message = wfMessage( 'unlinkedwikibase-infoaction-label-url' )->inContentLanguage();
		$target = $message->isDisabled() ? null : Title::newFromText( trim( $message->text() ) );
		if ( !$target || $target->isExternal() ) {
			return;
		}
		$pattern = '~(<tr\b[^>]*\bid="mw-unlinkedwikibase-infoaction-label"[^>]*>\s*<td\b[^>]*>)(.*?)(</td>)~s';
		$linkedHtml = preg_replace_callback( $pattern, static function ( array $match ) use ( $target ): string {
			if ( str_contains( $match[2], '<a ' ) ) {
				return $match[0];
			}
			return $match[1] . Html::rawElement( 'a', [ 'href' => $target->getLocalURL() ], $match[2] ) . $match[3];
		}, $html );
		if ( $linkedHtml !== null && $linkedHtml !== $html ) {
			$out->clearHTML();
			$out->addHTML( $linkedHtml );
		}
	}
}
