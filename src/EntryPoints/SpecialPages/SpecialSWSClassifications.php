<?php

declare( strict_types = 1 );

namespace AEWI\SWS\EntryPoints\SpecialPages;

use AEWI\SWS\EntryPoints\ClassificationLookup;
use AEWI\SWS\EntryPoints\ClassificationTypeStore;
use AEWI\SWS\EntryPoints\ClassificationValue;
use AEWI\SWS\EntryPoints\PageClassification;
use MediaWiki\Html\Html;
use MediaWiki\Message\Message;
use MediaWiki\Exception\PermissionsError;
use MediaWiki\SpecialPage\SpecialPage;

final class SpecialSWSClassifications extends SpecialPage {

	private const PAGE_SIZE = 100;

	public function __construct() {
		parent::__construct( 'SWSClassification' );
	}

	public function getRestriction(): string {
		return 'read';
	}

	public function getGroupName(): string {
		return 'sws';
	}

	public function getDescription(): Message {
		return $this->msg( 'sws-classifications-title' );
	}

	public function execute( $subPage ): void {
		$this->setHeaders();
		$this->checkPermissions();
		$out = $this->getOutput();
		$out->setCdnMaxage( 0 );
		$types = new ClassificationTypeStore();
		$request = $this->getRequest();
		if ( $request->wasPosted() ) {
			$this->saveType( $types );
			return;
		}
		$name = $request->getText( 'name' );
		$value = $request->getText( 'value' );
		$pair = $name !== '' ? PageClassification::pair( $name, $value === '' ? '1' : $value, false ) : null;
		if ( ( $name !== '' && $pair === null ) || ( $name === '' && $value !== '' ) ) {
			$out->addWikiMsg( 'sws-classifications-invalid' );
			return;
		}
		$name = $pair[0] ?? null;
		$value = $value === '' ? null : $pair[1];
		$lookup = new ClassificationLookup();
		if ( $name !== null ) {
			$path = $this->link( [], $this->getDescription()->text() );
			$path .= ' / ' . ( $value === null ? htmlspecialchars( $name ) : $this->link( [ 'name' => $name ], $name ) );
			if ( $value !== null ) {
				$path .= ' / ' . htmlspecialchars( $value );
			}
			$out->addHTML( Html::rawElement( 'p', [], $path ) );
		}
		if ( $value !== null ) {
			$this->showPages( $lookup, $name, $value, max( 0, $request->getInt( 'after' ) ) );
		} else {
			$this->showCounts( $lookup, $types->load( true ), $name );
		}
	}

	private function saveType( ClassificationTypeStore $types ): void {
		$this->checkReadOnly();
		if ( !$this->getAuthority()->isAllowed( ClassificationTypeStore::RIGHT ) ) {
			throw new PermissionsError( ClassificationTypeStore::RIGHT );
		}
		$request = $this->getRequest();
		if ( !$this->getUser()->matchEditToken( $request->getVal( 'token', '' ), $this->getName() ) ) {
			$this->getOutput()->addWikiMsg( 'sessionfailure' );
			return;
		}
		$pair = PageClassification::pair( $request->getText( 'classification' ), '1', false );
		$type = $request->getVal( 'type' );
		if ( $pair === null || !in_array( $type, ClassificationValue::TYPES, true ) ) {
			$this->getOutput()->addWikiMsg( 'sws-classifications-invalid' );
			return;
		}
		$types->save( $pair[0], $type );
		$this->getOutput()->redirect( $this->getPageTitle()->getFullURL(), 303 );
	}

	private function showCounts( ClassificationLookup $lookup, array $types, ?string $name ): void {
		$counts = $lookup->counts( $this->getAuthority(), $name );
		if ( $counts === [] ) {
			$this->getOutput()->addWikiMsg( 'sws-classifications-empty' );
			return;
		}
		$canEdit = $this->getAuthority()->isAllowed( ClassificationTypeStore::RIGHT );
		$language = $this->getLanguage();
		if ( $name === null ) {
			$html = $this->startTable( 'sws-classifications-name', 'sws-classifications-type', 'sws-classifications-count' );
		} else {
			$type = $types[$name] ?? 'text';
			$values = [];
			foreach ( $counts as $label => $count ) {
				$values[$label] = new ClassificationValue( $type, (string)$label );
			}
			uasort( $values, [ ClassificationValue::class, 'compare' ] );
			$counts = array_replace( array_fill_keys( array_keys( $values ), 0 ), $counts );
			$sortType = in_array( $type, [ 'number', 'boolean' ], true ) ? 'number' : 'text';
			$html = $this->startTableWithSort( $sortType, 'sws-classifications-value', 'sws-classifications-count' );
		}

		foreach ( $counts as $label => $count ) {
			$label = (string)$label;
			$formattedCount = $language->formatNum( $count );
			$countHtml = htmlspecialchars( $formattedCount );
			$cells = '';
			if ( $name === null ) {
				$current = $types[$label] ?? 'text';
				$cells .= Html::rawElement( 'td', [], $this->link( [ 'name' => $label ], $label ) );
				$cells .= Html::rawElement( 'td', [ 'data-sort-value' => $this->typeLabel( $current ) ],
					$canEdit ? $this->typeForm( $label, $current ) : htmlspecialchars( $this->typeLabel( $current ) ) );
			} else {
				$value = $values[$label];
				$query = [ 'name' => $name, 'value' => $label ];
				$formatted = $value->label( $language );
				$sortKey = $type === 'number' && $value->sortKey !== null ? $formatted : (string)$value->sortKey;
				$cells .= Html::rawElement( 'td', [ 'data-sort-value' => $sortKey ],
					$value->html( $language, $formatted, $value->url( $name ) ) );
				$countHtml = $this->link( $query, $formattedCount );
			}
			$cells .= Html::rawElement( 'td', [ 'data-sort-value' => $count ], $countHtml );
			$html .= Html::rawElement( 'tr', [], $cells );
		}
		$this->getOutput()->addHTML( $html . '</tbody></table>' );
	}

	private function typeLabel( string $type ): string {
		return $this->msg( 'sws-property-type-' . $type )->text();
	}

	private function typeForm( string $name, string $current ): string {
		$options = '';
		foreach ( ClassificationValue::TYPES as $type ) {
			$options .= Html::element( 'option', [ 'value' => $type, 'selected' => $type === $current ],
				$this->typeLabel( $type ) );
		}
		return Html::rawElement( 'form', [ 'method' => 'post', 'action' => $this->getPageTitle()->getLocalURL() ],
			Html::hidden( 'classification', $name ) .
			Html::hidden( 'token', $this->getUser()->getEditToken( $this->getName() ) ) .
			Html::rawElement( 'select', [ 'name' => 'type', 'aria-label' => $this->msg( 'sws-classifications-type' )->text() . ' – ' . $name ], $options ) .
			' ' . Html::element( 'button', [ 'type' => 'submit' ], $this->msg( 'sws-classifications-save' )->text() ) );
	}

	private function showPages( ClassificationLookup $lookup, string $name, string $value, int $after ): void {
		$result = $lookup->pages( $this->getAuthority(), $name, $value, $after, self::PAGE_SIZE );
		if ( $result['pages'] === [] ) {
			$this->getOutput()->addWikiMsg( 'sws-classifications-empty' );
		} else {
			$html = $this->startTable( 'sws-classifications-page' );
			foreach ( $result['pages'] as $title ) {
				$html .= Html::rawElement( 'tr', [], Html::rawElement( 'td', [],
					$this->getLinkRenderer()->makeKnownLink( $title, $title->getPrefixedText() ) ) );
			}
			$this->getOutput()->addHTML( $html . '</tbody></table>' );
		}
		$query = [ 'name' => $name, 'value' => $value ];
		$links = [];
		if ( $after > 0 ) {
			$links[] = $this->link( $query, $this->msg( 'sws-classifications-first' )->text() );
		}
		if ( $result['next'] !== null ) {
			$links[] = $this->link( $query + [ 'after' => $result['next'] ], $this->msg( 'sws-classifications-next' )->text() );
		}
		if ( $links !== [] ) {
			$this->getOutput()->addHTML( Html::rawElement( 'p', [], implode( ' · ', $links ) ) );
		}
	}

	private function startTable( string ...$headings ): string {
		return $this->startTableWithSort( null, ...$headings );
	}

	private function startTableWithSort( ?string $firstSortType, string ...$headings ): string {
		$this->getOutput()->addModules( 'jquery.tablesorter' );
		$cells = '';
		foreach ( $headings as $index => $heading ) {
			$cells .= Html::element( 'th', [ 'scope' => 'col', 'data-sort-type' => $index === 0 ? $firstSortType : null ],
				$this->msg( $heading )->text() );
		}
		return Html::openElement( 'table', [ 'class' => 'wikitable sortable' ] ) .
			'<thead><tr>' . $cells . '</tr></thead><tbody>';
	}

	private function link( array $query, string $label ): string {
		return Html::element( 'a', [ 'href' => $this->getPageTitle()->getLocalURL( $query ) ], $label );
	}
}
