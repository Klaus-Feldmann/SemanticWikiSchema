<?php

declare( strict_types = 1 );

namespace AEWI\SWS\Application\SubjectSummaries;

use AEWI\SWS\Domain\Schema\SchemaName;

readonly class SubjectSummaryQuery {

	public function __construct(
		/** Only Subjects of this Schema; null for every Schema. */
		public ?SchemaName $schemaName,
		/** Empty for no search. */
		public string $search,
		public SubjectSummarySort $sort,
		/** Descending with SubjectSummarySort::Newest, which lists the newest first. */
		public SortDirection $direction,
		/** The last row of the previous page; null for the first page. */
		public ?SubjectSummaryCursor $after,
		public int $limit,
		/** Continue a filtered candidate traversal after an internal index scan limit. */
		public bool $continueOnScanLimit = false,
	) {
	}

}
