<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints;

use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\Output\OutputPage;

final class FieldPageHeading {

	public static function apply( OutputPage $out ): void {
		$title = $out->getTitle();
		if ( $out->getActionName() !== 'view' || !$out->isArticle() ) {
			return;
		}
		$metadata = FieldPageMetadata::resolve( $title, $out->getAuthority() );
		if ( $metadata === null ) {
			return;
		}
		[ $reference, $field, $option ] = $metadata;
		$label = $option;
		if ( $option === null ) {
			$labels = $field->getLabels();
			$contentLanguage = MediaWikiServices::getInstance()->getContentLanguage()->getCode();
			$label = $labels[$out->getLanguage()->getCode()] ?? $labels[$contentLanguage] ?? $reference->field;
		}
		$display = $option === null ? $reference->schema->text . '-' . $label :
			substr( $title->getDBkey(), 0, (int)strrpos( $title->getDBkey(), '/' ) ) . '/' . $label;
		self::set( $out, $title->getNsText() . ':' . $display, $title->getPrefixedText() );
	}

	private static function set( OutputPage $out, string $display, string $actual ): void {
		if ( $display === $actual ) {
			return;
		}
		$out->setPageTitle( Html::element( 'bdi', [], $display ) );
		$out->setHTMLTitle( $out->msg( 'pagetitle' )->plaintextParams( $display ) );
		$out->addSubtitle( Html::element( 'code', [ 'class' => 'ext-sws-field-page-id' ], $actual ) );
	}
}
