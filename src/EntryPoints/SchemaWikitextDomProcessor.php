<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use AEWI\SWS\EntryPoints\Processing\FieldWikitextContext;
use AEWI\SWS\Persistence\MediaWiki\Subject\MediaWikiSubjectRepository;
use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Parser\ParserOutputFlags;
use MediaWiki\Parser\Parsoid\Config\PageConfig;
use MediaWiki\Title\Title;
use Wikimedia\Parsoid\Core\DomSourceRange;
use Wikimedia\Parsoid\DOM\Element;
use Wikimedia\Parsoid\DOM\Node;
use Wikimedia\Parsoid\Ext\DOMDataUtils;
use Wikimedia\Parsoid\Ext\DOMProcessor;
use Wikimedia\Parsoid\Ext\ParsoidExtensionAPI;

final class SchemaWikitextDomProcessor extends DOMProcessor {

	private const GENERATED = 'mw:Extension/sws-schema-wikitext';

	public function wtPostprocess( ParsoidExtensionAPI $extApi, Node $root, array $options ): void {
		$config = $extApi->getPageConfig();
		$output = $extApi->getMetadata();
		if ( !$config instanceof PageConfig || !$output instanceof ParserOutput ||
			!$root instanceof Element || $root->localName !== 'body' ||
			FieldWikitextContext::isActive() || !$config->getRevisionId() ||
			!$config->getRevisionContent()?->hasRole( MediaWikiSubjectRepository::SLOT_NAME ) ) {
			return;
		}

		$title = Title::newFromLinkTarget( $config->getLinkTarget() );
		if ( !$title->canExist() || $title->getContentModel() !== 'wikitext' ) {
			return;
		}

		// Prepare the same schema programs and dependency metadata as the classic parse.
		$probe = MediaWikiServices::getInstance()->getParserFactory()->create();
		$probe->startExternalParse( $title, $config->getParserOptions(), Parser::OT_HTML, true, $config->getRevisionId() );
		$source = '';
		SchemaWikitextHooks::onParserBeforeInternalParse( $probe, $source, null );
		$probe->getOutput()->collectMetadata( $output );
		if ( $source === '' ) {
			return;
		}

		// Generated content has no offsets in the stored main slot and is never serialized back.
		$output->setOutputFlag( ParserOutputFlags::PREVENT_SELECTIVE_UPDATE );
		$fragment = FieldWikitextContext::run( static fn () =>
			$extApi->wikitextToDOM( ltrim( $source, "\n" ), [
				'processInNewFrame' => true,
				'clearDSROffsets' => true,
			], true )
		);
		if ( $fragment->firstChild !== null ) {
			$wrapper = $extApi->getTopLevelDoc()->createElement( 'div' );
			$wrapper->setAttribute( 'typeof', self::GENERATED );
			$wrapper->setAttribute( 'about', $extApi->newAboutId() );
			// Section wrapping expects a source range for encapsulated content, even when its offsets are unknown.
			DOMDataUtils::getDataParsoid( $wrapper )->dsr = new DomSourceRange( null, null, null, null );
			$wrapper->appendChild( $fragment );
			$root->appendChild( $wrapper );
			// Optional consumers of generated wikitext can process the appended DOM
			// even when their own top-level Parsoid postprocessor has already run.
			MediaWikiServices::getInstance()->getHookContainer()->run(
				'SWSGeneratedWikitext', [ $extApi, $root, $wrapper ]
			);
		}
	}

	public function htmlPreprocess( ParsoidExtensionAPI $extApi, Element $root ): void {
		foreach ( $root->getElementsByTagName( 'div' ) as $element ) {
			if ( $element->getAttribute( 'typeof' ) === self::GENERATED ) {
				$element->parentNode?->removeChild( $element );
			}
		}
	}
}
