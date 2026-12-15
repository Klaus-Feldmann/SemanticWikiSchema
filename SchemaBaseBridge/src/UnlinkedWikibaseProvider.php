<?php

declare( strict_types = 1 );
namespace SWSBaseBridge;

use MediaWiki\Extension\UnlinkedWikibase\Wikibase;
use MediaWiki\MediaWikiServices;

final class UnlinkedWikibaseProvider {
	public static function get(): Wikibase {
		$services = MediaWikiServices::getInstance();
		$name = 'UnlinkedWikibase.Wikibase';
		return $services->hasService( $name ) ? $services->getService( $name ) : new Wikibase();
	}
}
