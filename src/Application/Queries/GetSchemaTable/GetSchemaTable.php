<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Application\Queries\GetSchemaTable;

use AEWI\SWS\Application\FieldPages\FieldPageReference;
use AEWI\SWS\Application\SubjectLookup;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummary;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryCursor;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryLookup;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryQuery;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummarySort;
use AEWI\SWS\Domain\Identity\LocalizedIdentity;
use AEWI\SWS\Domain\Schema\FieldKeyChanges;
use AEWI\SWS\Domain\Schema\Property\PageProperty;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\PropertyDefinition;
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Subject\Subject;
use AEWI\SWS\Domain\Subject\SubjectId;
use AEWI\SWS\Domain\Subject\SubjectIdList;
use AEWI\SWS\Domain\Value\NeoValue;
use Closure;
use InvalidArgumentException;

final readonly class GetSchemaTable {

	private const int MAX_FILTER_BATCHES = 12;
	private const int BATCH_SIZE = 200;
	private const int MAX_SCAN_BATCHES = 100;

	public function __construct(
		private SubjectSummaryLookup $summaries,
		private SubjectLookup $subjects,
		private ?Closure $fieldPageLink = null,
		private ?Closure $pageLabel = null,
		private ?Closure $booleanLabel = null,
	) {
	}

	public function read(
		Schema $schema, SubjectSummaryQuery $query, string $language, string $contentLanguage,
		?SchemaTableOptions $options = null
	): array {
		$options ??= new SchemaTableOptions();
		$definitions = $schema->getAllProperties()->asMap();
		$filterInfo = null;
		if ( $options->filter !== null ) {
			[ $filterKey, $optionId ] = $options->filter;
			$filterField = $definitions[$filterKey] ?? null;
			$option = $filterField instanceof SelectProperty ? $filterField->getOption( $optionId ) : null;
			if ( $option === null ) {
				throw new InvalidArgumentException( 'Unknown select field or option' );
			}
			$filterInfo = [
				'field' => self::fieldLabel( $filterField, $filterKey, $language, $contentLanguage ),
				'value' => $option->getLabel(),
			];
		}

		$keys = $options->columns ?: array_keys( $definitions );
		if ( array_diff( $keys, array_keys( $definitions ) ) || array_diff( array_keys( $options->headings ), $keys ) ) {
			throw new InvalidArgumentException( 'Unknown or omitted table column' );
		}
		$filterColumn = $options->hideFilterForPage && $options->filter !== null &&
			in_array( $options->filter[0], $keys, true ) ? $options->filter[0] : null;
		if ( $filterColumn !== null && !$options->showFilteredColumn ) {
			$keys = array_values( array_diff( $keys, [ $filterColumn ] ) );
		}
		if (
			( $options->orderKind === 'field' && !in_array( $options->orderColumn, $keys, true ) ) ||
			( $options->orderKind === 'meta' && !in_array( $options->orderColumn, [ 'id', 'label', 'page', 'description', 'language' ], true ) )
		) {
			throw new InvalidArgumentException( 'Unknown or hidden sorting column' );
		}

		if ( array_diff( array_keys( $options->columnFilters['field'] ?? [] ), $keys ) ||
			array_diff( array_keys( $options->columnFilters['meta'] ?? [] ),
				array_intersect( $options->meta, [ 'id', 'label', 'page', 'description', 'language' ] ) )
		) {
			throw new InvalidArgumentException( 'Unknown or hidden filter column' );
		}

		$columns = [];
		$fields = [];
		foreach ( $keys as $key ) {
			$field = $definitions[$key];
			$fields[$key] = $field;
			$columns[] = [
				'key' => (string)$key,
				'label' => $options->headings[$key] ?? self::fieldLabel( $field, (string)$key, $language, $contentLanguage ),
				'description' => $field->getDescription(),
			] + $this->link( $schema, (string)$key );
		}

		if ( $options->orderColumn !== null ) {
			[ $rows, $next ] = $this->sortedRows( $schema, $query, $fields, $options, $language );
			$partial = false;
		} else {
			[ $rows, $next ] = $this->streamRows( $schema, $query, $fields, $options, $language );
			$partial = $next !== null && count( $rows ) < $query->limit;
		}
		return [
			'columns' => $columns,
			'meta' => $options->meta,
			'rows' => $rows,
			'schemaLabel' => $schema->getIdentity()?->label( $language ) ?? $schema->getName()->getText(),
			'filterLabel' => $filterInfo,
			'filterColumn' => $filterColumn,
			'filterColumnVisible' => $filterColumn !== null && $options->showFilteredColumn,
			'initialOrder' => $query->sort === SubjectSummarySort::Name ?
				[ 'kind' => 'meta', 'key' => 'label', 'direction' => 'asc' ] : null,
			'nextCursor' => $next,
			'partial' => $partial,
		];
	}

	private static function fieldLabel( PropertyDefinition $field, string $key, string $language, string $contentLanguage ): string {
		$labels = $field->getLabels();
		return $labels[$language] ?? $labels[$contentLanguage] ?? $key;
	}

	private function streamRows(
		Schema $schema, SubjectSummaryQuery $query, array $fields, SchemaTableOptions $options, string $language
	): array {
		$rows = [];
		$after = $query->after;
		$filtered = $options->filter !== null || $options->search !== '' || $options->columnFilters !== [];
		$useCheckpoints = $filtered && $query->limit >= 50;
		$maxBatches = $useCheckpoints ? self::MAX_SCAN_BATCHES :
			( !$filtered && $query->limit <= self::BATCH_SIZE ? 1 : self::MAX_FILTER_BATCHES );
		for ( $batch = 0; $batch < $maxBatches; $batch++ ) {
			$limit = $useCheckpoints ? self::BATCH_SIZE : min( self::BATCH_SIZE, $query->limit - count( $rows ) );
			[ $matches, $after, $checkpoints, $lastCandidate ] = $this->matchingBatch(
				$schema, $query, $fields, $options, $language, $after, $limit
			);
			foreach ( $matches as [ $summary, $subject, $statements ] ) {
				$rows[] = $this->row( $schema, $fields, $summary, $subject, $statements, $language );
				if ( count( $rows ) === $query->limit ) {
					if ( $summary->subjectId !== $lastCandidate && isset( $checkpoints[$summary->subjectId] ) ) {
						$after = $checkpoints[$summary->subjectId];
					}
					break 2;
				}
			}
			if ( $after === null ) {
				break;
			}
		}
		return [ $rows, $after?->encode() ];
	}

	private function sortedRows(
		Schema $schema, SubjectSummaryQuery $query, array $fields, SchemaTableOptions $options, string $language
	): array {
		$ranked = [];
		$after = null;
		$order = new TableOrder( $language, $options->descending );
		for ( $batch = 0; $batch < self::MAX_SCAN_BATCHES; $batch++ ) {
			[ $matches, $after ] = $this->matchingBatch( $schema, $query, $fields, $options, $language, $after, self::BATCH_SIZE );
			foreach ( $matches as [ $summary, $subject, $statements ] ) {
				$key = $options->orderColumn;
				$value = $options->orderKind === 'field' ?
					TableOrder::fieldKey( $fields[$key], ( $statements[$key] ?? null )?->getValue(), $this->pageLabel ) :
					$this->metadataKey( $key, $summary, $subject, $language );
				$ranked[] = [ $summary, $value ];
			}
			if ( $after === null ) {
				break;
			}
		}
		if ( $after !== null ) {
			throw new TableOrderLimitExceeded();
		}
		usort( $ranked, static fn ( array $a, array $b ): int =>
			$order->compare( $a[1], $b[1], $a[0]->subjectId, $b[0]->subjectId )
		);
		$selected = array_column( array_slice( $ranked, $options->offset, $query->limit ), 0 );
		$rows = [];
		foreach ( $this->readMatches( $schema, $selected, $fields, $options, $language ) as [ $summary, $subject, $statements ] ) {
			$rows[] = $this->row( $schema, $fields, $summary, $subject, $statements, $language );
		}
		$end = $options->offset + count( $selected );
		return [ $rows, $end < count( $ranked ) ? 'offset:' . $end : null ];
	}

	private function matchingBatch(
		Schema $schema, SubjectSummaryQuery $query, array $fields, SchemaTableOptions $options, string $language,
		?SubjectSummaryCursor $after, int $limit
	): array {
		$page = $this->summaries->getSubjectSummaries( new SubjectSummaryQuery(
			$query->schemaName, $query->search, $query->sort, $query->direction, $after, $limit,
			$query->continueOnScanLimit || $options->filter !== null || $options->orderColumn !== null
		) );
		$last = $page->summaries === [] ? null : $page->summaries[array_key_last( $page->summaries )]->subjectId;
		return [ $this->readMatches( $schema, $page->summaries, $fields, $options, $language ), $page->nextCursor, $page->checkpoints, $last ];
	}

	private function readMatches(
		Schema $schema, array $summaries, array $fields, SchemaTableOptions $options, string $language
	): iterable {
		$ids = array_map( static fn ( SubjectSummary $row ) => new SubjectId( $row->subjectId ), $summaries );
		$subjects = $this->subjects->getSubjects( new SubjectIdList( $ids ) );
		foreach ( $summaries as $index => $summary ) {
			$subject = $subjects->getSubject( $ids[$index] );
			if ( $subject === null || !$subject->getSchemaReference()->isLocal() ||
				$subject->getSchemaName()->getText() !== $schema->getName()->getText()
			) {
				continue;
			}
			$statements = $subject->getStatements()->asArray();
			if ( $subject->getFieldKeyVersion() < $schema->getFieldKeyVersion() ) {
				$statements = FieldKeyChanges::transfer( [
					'statements' => $statements,
					'fieldKeyVersion' => $subject->getFieldKeyVersion(),
				], $schema->getFieldKeyChanges() )['statements'];
			}
			if ( $options->filter !== null ) {
				[ $key, $option ] = $options->filter;
				$values = ( $statements[$key] ?? null )?->getValue()->toScalars();
				if ( !is_array( $values ) || !in_array( $option, $values, true ) ) {
					continue;
				}
			}
			if ( ( $options->search !== '' || $options->columnFilters !== [] ) && !$this->matchesSearch(
				$schema, $fields, $summary, $subject, $statements, $language, $options
			) ) {
				continue;
			}
			yield [ $summary, $subject, $statements ];
		}
	}

	private function matchesSearch(
		Schema $schema, array $fields, SubjectSummary $summary, Subject $subject,
		array $statements, string $language, SchemaTableOptions $options
	): bool {
		$globalMatch = $options->search === '';
		$metaFilters = $options->columnFilters['meta'] ?? [];
		$fieldFilters = $options->columnFilters['field'] ?? [];
		foreach ( array_intersect( $options->meta, [ 'id', 'label', 'page', 'description', 'language' ] ) as $key ) {
			$term = $metaFilters[$key] ?? null;
			if ( $globalMatch && $term === null ) {
				continue;
			}
			$value = $key === 'id' ? $subject->id->text : (string)$this->metadataKey( $key, $summary, $subject, $language );
			$text = SchemaTableOptions::normalizeSearch( $value );
			if ( $term !== null && !str_contains( $text, $term ) ) {
				return false;
			}
			$globalMatch = $globalMatch || str_contains( $text, $options->search );
		}
		foreach ( $fields as $key => $field ) {
			$term = $fieldFilters[$key] ?? null;
			if ( $globalMatch && $term === null ) {
				continue;
			}
			$columnMatch = $term === null;
			$parts = $this->cell( $schema, (string)$key, $field, ( $statements[$key] ?? null )?->getValue(), false );
			foreach ( $parts as $part ) {
				$text = SchemaTableOptions::normalizeSearch( $this->searchText( $part, $options ) );
				$columnMatch = $columnMatch || str_contains( $text, $term );
				$globalMatch = $globalMatch || str_contains( $text, $options->search );
				if ( $columnMatch && $globalMatch ) {
					break;
				}
			}
			if ( !$columnMatch ) {
				return false;
			}
		}
		return $globalMatch;
	}

	private function searchText( mixed $part, SchemaTableOptions $options ): string {
		$text = match ( true ) {
			is_bool( $part ) => $this->booleanLabel === null ? json_encode( $part ) : ( $this->booleanLabel )( $part ),
			is_array( $part ) => $part['text'] ?? ( ( $part['label'] ?? '' ) ?: ( $part['url'] ?? null ) ) ??
				$part['page'] ?? $part['target'] ?? json_encode( $part, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ),
			default => (string)$part,
		};
		if ( isset( $part['language'] ) && in_array( 'value-languages', $options->meta, true ) ) {
			$text .= ' (' . $part['language'] . ')';
		}
		return (string)$text;
	}

	private function row(
		Schema $schema, array $fields, SubjectSummary $summary, Subject $subject, array $statements, string $language
	): array {
		$identity = $subject->getIdentity();
		$label = self::localizedText( $identity, $identity?->labels ?? [], $language );
		$label['text'] ??= $subject->getLabel()?->text ?? $summary->displayName;
		$cells = [];
		foreach ( $fields as $key => $field ) {
			$cells[] = $this->cell( $schema, (string)$key, $field, ( $statements[$key] ?? null )?->getValue() );
		}
		return [
			'id' => $subject->id->text,
			'page' => $summary->pageTitle,
			'label' => $label,
			'description' => self::localizedText( $identity, $identity?->descriptions ?? [], $language ),
			'language' => $identity?->language,
			'cells' => $cells,
		];
	}

	private function metadataKey( string $key, SubjectSummary $summary, Subject $subject, string $language ): string|int|null {
		$identity = $subject->getIdentity();
		return match ( $key ) {
			'id' => preg_match( '/^E[0-9]+$/D', $subject->id->text ) === 1 ? (int)substr( $subject->id->text, 1 ) : $subject->id->text,
			'label' => $identity?->label( $language ) ?? $subject->getLabel()?->text ?? $summary->displayName,
			'page' => $summary->pageTitle,
			'description' => $identity?->description( $language ),
			'language' => $identity?->language,
		};
	}

	private static function localizedText( ?LocalizedIdentity $identity, array $texts, string $language ): array {
		foreach ( [ $language, $identity?->language ?? '', 'en' ] as $candidate ) {
			if ( trim( $texts[$candidate] ?? '' ) !== '' ) {
				return [ 'text' => $texts[$candidate], 'language' => $candidate ];
			}
		}
		return [ 'text' => null, 'language' => null ];
	}

	private function cell( Schema $schema, string $key, PropertyDefinition $field, ?NeoValue $value, bool $includeLinks = true ): array {
		if ( $value === null || $value->isEmpty() ) {
			return [];
		}
		$raw = $value->toScalars();
		$parts = is_array( $raw ) && array_is_list( $raw ) ? $raw : [ $raw ];
		$out = [];
		foreach ( $parts as $part ) {
			if ( $field instanceof SelectProperty && is_string( $part ) ) {
				$option = $field->getOption( $part );
				$settings = $field->getWikiLink();
				$link = !$includeLinks || $option === null || ( $settings['values'] ?? true ) === false ? [] :
					$this->link( $schema, $key, $part, $settings['optionTargets'][$part] ?? null );
				$part = $link === [] ? ( $option?->getLabel() ?? $part ) :
					[ 'text' => $option->getLabel() ] + $link;
			} elseif ( $field instanceof PageProperty && is_string( $part ) ) {
				$part = [ 'page' => $part, 'text' => $this->pageLabel === null ? $part : ( $this->pageLabel )( $part ) ];
			}
			$out[] = $part;
		}
		return $out;
	}
	private function link( Schema $schema, string $key, ?string $option = null, ?string $target = null ): array {
		$id = $schema->getId();
		if ( $this->fieldPageLink === null || $id === null ) {
			return [];
		}
		try {
			$reference = new FieldPageReference( $id, $key, $option );
		} catch ( InvalidArgumentException ) {
			// Old or imported data can contain identifiers outside the link contract.
			return [];
		}
		return ( $this->fieldPageLink )( $reference, $target ) ?? [];
	}

}
