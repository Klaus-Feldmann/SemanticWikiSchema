<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Application\Queries\GetSchemaTable;

use InvalidArgumentException;
use AEWI\SWS\Application\SubjectSummaries\SortDirection;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryCursor;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummarySort;

final class SchemaTableOptions {

	/** @var list<string> */
	public array $columns = [];
	/** @var array<string,string> */
	public array $headings = [];
	/** @var list<string> */
	public array $meta = [];
	/** @var array{string,string}|null */
	public ?array $filter = null;
	public SubjectSummarySort $sort = SubjectSummarySort::Newest;
	public bool $showFilteredColumn = false;
	public bool $hideFilterForPage = false;
	public ?string $orderKind = null;
	public ?string $orderColumn = null;
	public bool $descending = false;
	public int $offset = 0;
	public int $pageSize = 50;
	public string $language = '';
	public string $search = '';
	public string $source = '';

	/** @var array<string,array<string,string>> */
	public array $columnFilters = [];

	public function setColumnFilters( string $json ): void {
		if ( strlen( $json ) > 16000 ) {
			throw new InvalidArgumentException( 'Invalid table column filters' );
		}
		$filters = json_decode( $json, true, 4, JSON_THROW_ON_ERROR );
		if ( !is_array( $filters ) || !array_is_list( $filters ) ) {
			throw new InvalidArgumentException( 'Invalid table column filters' );
		}
		foreach ( $filters as $entry ) {
			if ( !is_array( $entry ) || !array_is_list( $entry ) || count( $entry ) !== 3 ) {
				throw new InvalidArgumentException( 'Invalid table column filter' );
			}
			[ $kind, $key, $value ] = $entry;
			if ( !in_array( $kind, [ 'meta', 'field' ], true ) || !is_string( $key ) ||
				$key === '' || strlen( $key ) > 255 || !is_string( $value ) || strlen( $value ) > 1000 ||
				isset( $this->columnFilters[$kind][$key] )
			) {
				throw new InvalidArgumentException( 'Invalid table column filter' );
			}
			$term = self::normalizeSearch( $value );
			if ( $term !== '' ) {
				$this->columnFilters[$kind][$key] = $term;
			}
		}
		foreach ( $this->columnFilters as &$columns ) {
			ksort( $columns, SORT_STRING );
		}
		ksort( $this->columnFilters, SORT_STRING );
	}

	public function setSearch( string $search ): void {
		if ( strlen( $search ) > 1000 || preg_match( '//u', $search ) !== 1 ) {
			throw new InvalidArgumentException( 'Invalid table search' );
		}
		$this->search = self::normalizeSearch( $search );
	}

	public static function normalizeSearch( string $text ): string {
		$text = \Normalizer::normalize( $text ) ?: $text;
		return mb_convert_case( trim( preg_replace( '/\\s+/u', ' ', $text ) ?? $text ), MB_CASE_FOLD, 'UTF-8' );
	}

	/** @param list<string> $arguments */
	public static function parse( array $arguments ): self {
		$options = new self();
		if ( !array_is_list( $arguments ) || count( $arguments ) > 60 ) {
			throw new InvalidArgumentException( 'Invalid table options' );
		}

		foreach ( $arguments as $argument ) {
			if ( !is_string( $argument ) || strlen( $argument ) > 12000 || !str_contains( $argument, '=' ) ) {
				throw new InvalidArgumentException( 'Invalid table option' );
			}
			[ $key, $value ] = array_map( 'trim', explode( '=', $argument, 2 ) );
			switch ( $key ) {
				case 'meta':
					$items = array_map( 'trim', explode( ',', $value ) );
					if ( array_diff( $items, [ 'id', 'label', 'page', 'description', 'language', 'field-ids', 'value-languages' ] ) ) {
						throw new InvalidArgumentException( 'Invalid table metadata' );
					}
					$options->meta = array_values( array_unique( array_merge( $options->meta, $items ) ) );
					break;
				case 'columns':
					$fields = array_map( self::fieldKey( ... ), explode( ',', $value ) );
					$options->columns = array_values( array_unique( array_merge( $options->columns, $fields ) ) );
					break;
				case 'heading':
					[ $field, $heading ] = self::assignment( $value );
					$options->headings[$field] = $heading;
					break;
				case 'filter':
					if ( $options->filter !== null ) {
						throw new InvalidArgumentException( 'This table accepts one selection filter' );
					}
					[ $field, $option ] = self::assignment( $value );
					$options->filter = [ $field, rawurldecode( $option ) ];
					break;
				case 'filtered-column':
					if ( $value !== 'show' ) {
						throw new InvalidArgumentException( 'Invalid filtered column option' );
					}
					$options->showFilteredColumn = true;
					break;
				case 'sort':
					$options->sort = match ( $value ) {
						'name' => SubjectSummarySort::Name,
						'newest' => SubjectSummarySort::Newest,
						default => throw new InvalidArgumentException( 'Invalid table sort' ),
					};
					break;
				default:
					throw new InvalidArgumentException( 'Unknown table option' );
			}
		}

		return $options;
	}

	private static function fieldKey( string $value ): string {
		$key = rawurldecode( trim( $value ) );
		if ( $key === '' || strlen( $key ) > 255 || preg_match( '//u', $key ) !== 1 ) {
			throw new InvalidArgumentException( 'Invalid table field' );
		}
		return $key;
	}

	/** @return array{string,string} */
	private static function assignment( string $value ): array {
		[ $field, $assigned ] = array_pad( explode( '=', $value, 2 ), 2, '' );
		$assigned = trim( $assigned );
		if ( $assigned === '' || strlen( $assigned ) > 4096 ) {
			throw new InvalidArgumentException( 'Missing table option value' );
		}
		return [ self::fieldKey( $field ), $assigned ];
	}

	public function direction(): SortDirection {
		return $this->sort === SubjectSummarySort::Name ? SortDirection::Ascending : SortDirection::Descending;
	}

	public function setOrder( string $kind, string $key, string $direction ): void {
		if ( $kind === '' && $key === '' && $direction === '' ) {
			return;
		}
		if ( !in_array( $kind, [ 'field', 'meta' ], true ) || $key === '' || strlen( $key ) > 255 ||
			!in_array( $direction, [ 'asc', 'desc' ], true )
		) {
			throw new InvalidArgumentException( 'Invalid column order' );
		}
		$this->orderKind = $kind;
		$this->orderColumn = $key;
		$this->descending = $direction === 'desc';
	}

	private function cursorScope( string $schema ): string {
		return hash( 'sha256', json_encode( [
			$schema, $this->filter, $this->sort->value, $this->orderKind, $this->orderColumn,
			$this->descending, $this->pageSize, $this->language, $this->search, $this->source,
			$this->columns, $this->meta, $this->hideFilterForPage, $this->showFilteredColumn,
			...( $this->columnFilters === [] ? [] : [ $this->columnFilters ] ),
		], JSON_THROW_ON_ERROR ) );
	}

	public function decodeCursor( string $schema, string $raw ): ?SubjectSummaryCursor {
		if ( $raw === '' ) {
			return null;
		}
		[ $scope, $cursor ] = array_pad( explode( '.', $raw, 2 ), 2, '' );
		if ( $scope !== $this->cursorScope( $schema ) ) {
			throw new InvalidArgumentException( 'Cursor belongs to another table query' );
		}
		if ( $this->orderColumn !== null ) {
			if ( preg_match( '/^offset:([1-9][0-9]{0,5})$/D', $cursor, $matches ) !== 1 ) {
				throw new InvalidArgumentException( 'Invalid table offset' );
			}
			$this->offset = (int)$matches[1];
			return null;
		}
		return SubjectSummaryCursor::decode( $cursor, $this->sort, $this->direction() );
	}

	public function encodeCursor( string $schema, ?string $cursor ): ?string {
		return $cursor === null ? null : $this->cursorScope( $schema ) . '.' . $cursor;
	}
}
