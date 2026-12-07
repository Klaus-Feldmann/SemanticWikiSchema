<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\SpecialPages;

use MediaWiki\Html\Html;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Message\Message;
use MediaWiki\SpecialPage\SpecialPage;
use AEWI\SWS\SWSExtension;
use AEWI\SWS\Presentation\DocumentationUrl;

class SpecialSWS extends SpecialPage {

	public function __construct() {
		parent::__construct( 'SWS' );
	}

	/**
	 * @param ?string $subPage
	 */
	public function execute( $subPage ): void {
		parent::execute( $subPage );
		$this->addHelpLink( DocumentationUrl::GettingStarted->value, true );

		SWSExtension::getInstance()->newFrontendModuleLoader()->load( $this->getOutput(), $this->getSkin() );

		$attributes = [
			'id' => 'ext-sws-overview',
			'data-mw-sws-graph-explorer-url' => $this->getGraphExplorerUrl(),
		];

		// Special:GraphStores is restricted, and Special:SpecialPages lists it only to those who may use
		// it. Offering a link here to anyone else would lead to a permissions error instead of a page.
		if ( $this->getAuthority()->isAllowed( SWSExtension::ADMIN_RIGHT ) ) {
			$attributes['data-mw-sws-can-manage-graph-stores'] = 'true';
		}

		if ( $this->canEditConfiguration() ) {
			$attributes['data-mw-sws-can-edit-configuration'] = 'true';
		}

		if ( SWSExtension::getInstance()->getPageIdentifiersLookup()->wikiHasSubjects() ) {
			$attributes['data-mw-sws-wiki-has-subjects'] = 'true';
		}

		$this->getOutput()->addHTML( Html::element( 'div', $attributes ) );
	}

	private function getGraphExplorerUrl(): string {
		$default = rtrim( $this->getConfig()->get( MainConfigNames::ExtensionAssetsPath ), '/' )
			. '/SemanticWikiSchema/graph-explorer/envendpoint.html';
		$url = trim( $this->msg( 'sws-graph-explorer-url' )->inContentLanguage()->params( $default )->plain() );

		if ( preg_match( '/[\x00-\x20\x7f]/', $url ) || str_contains( $url, '\\' ) ) {
			return $default;
		}
		if ( str_starts_with( $url, '/' ) && !str_starts_with( $url, '//' ) ) {
			return $url;
		}
		if ( preg_match( '~^https?://~i', $url ) && filter_var( $url, FILTER_VALIDATE_URL ) !== false ) {
			return $url;
		}
		return $default;
	}

	/**
	 * The map offers the configuration page only to those who may edit it, as with Graph stores.
	 */
	private function canEditConfiguration(): bool {
		if ( !SWSExtension::getInstance()->isInWikiConfigEnabled() ) {
			return false;
		}

		$configTitle = MediaWikiServices::getInstance()->getTitleFactory()
			->makeTitle( NS_MEDIAWIKI, SWSExtension::CONFIG_PAGE_TITLE );

		return $this->getAuthority()->probablyCan( 'edit', $configTitle );
	}

	public function getGroupName(): string {
		return 'sws';
	}

	public function getDescription(): Message {
		return $this->msg( 'sws-special-sws' );
	}

}
