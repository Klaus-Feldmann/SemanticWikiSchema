<?php

declare( strict_types = 1 );

require __DIR__ . '/bootstrap.php';

use AEWI\SWS\Application\Queries\GetSchemaTable\GetSchemaTable;
use AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions;
use AEWI\SWS\Application\Queries\GetSchemaTable\TableOrder;
use AEWI\SWS\Application\SubjectLookup;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaries;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummary;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryCursor;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryLookup;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryQuery;
use AEWI\SWS\Domain\Identity\LocalizedIdentity;
use AEWI\SWS\Domain\Identity\SchemaId;
use AEWI\SWS\Domain\Schema\Property\NumberProperty;
use AEWI\SWS\Domain\Schema\Property\PageProperty;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\Property\SelectOption;
use AEWI\SWS\Domain\Schema\PropertyCore;
use AEWI\SWS\Domain\Schema\PropertyDefinitions;
use AEWI\SWS\Domain\Schema\PropertyName;
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Schema\SchemaName;
use AEWI\SWS\Domain\Statement;
use AEWI\SWS\Domain\Subject\StatementList;
use AEWI\SWS\Domain\Subject\Subject;
use AEWI\SWS\Domain\Subject\SubjectId;
use AEWI\SWS\Domain\Subject\SubjectIdList;
use AEWI\SWS\Domain\Subject\SubjectMap;
use AEWI\SWS\Domain\Value\NumberValue;
use AEWI\SWS\Domain\Value\StringValue;

function expect( mixed $actual, mixed $expected, string $test ): void {
	if ( $actual !== $expected ) {
		throw new RuntimeException( $test . ': ' . var_export( $actual, true ) );
	}
}

$core = new PropertyCore( '', false, null );
$schema = new Schema(
	new SchemaName( 'S11' ), '', new PropertyDefinitions( [
		'FQ1' => new SelectProperty( new PropertyCore( '', false, null, labels: [ 'de' => 'Quelle' ] ),
			[ new SelectOption( 'aewi', 'AufEinWort' ), new SelectOption( 'wp', 'Wikipedia' ) ], false ),
		'FN1' => NumberProperty::fromPartialJson( $core, [] ),
		'FK3' => new PageProperty( $core, false, false, null, null, 14 ),
	] ), false, new SchemaId( 'S11' ), new LocalizedIdentity( 'de', [ 'de' => 'Vorlage' ] )
);
$index = new class implements SubjectSummaryLookup {
	public function getSubjectSummaries( SubjectSummaryQuery $query ): SubjectSummaries {
		$start = $query->after === null ? 1 : (int)substr( $query->after->subjectId, 1 ) + 1;
		$end = min( $start + $query->limit - 1, 2205 );
		$rows = $checkpoints = [];
		for ( $n = $start; $n <= $end; $n++ ) {
			$id = 'E' . $n;
			$rows[] = new SubjectSummary( $id, 'Vorlage ' . $n, false, 'S11', $n, 'Vorlage:V' . $n, '', null );
			$checkpoints[$id] = new SubjectSummaryCursor( $query->sort, $query->direction, null, $id );
		}
		return new SubjectSummaries( $rows, $end < 2205 ? $checkpoints['E' . $end] : null, $checkpoints );
	}
};
$lookup = new class( $schema ) implements SubjectLookup {
	public function __construct( private Schema $schema ) {
	}
	public function getSubject( SubjectId $id ): ?Subject {
		$n = (int)substr( $id->text, 1 );
		return new Subject( $id, null, $this->schema->getReference(), new StatementList( [
			new Statement( new PropertyName( 'FQ1' ), 'select', new StringValue( $n % 2 ? 'aewi' : 'wp' ) ),
			new Statement( new PropertyName( 'FN1' ), 'number', new NumberValue( 3000 - $n ) ),
			new Statement( new PropertyName( 'FK3' ), 'page', new StringValue( 'Kategorie:SWS Entität überarbeiten' ) ),
		] ) );
	}
	public function getSubjects( SubjectIdList $ids ): SubjectMap {
		return new SubjectMap( ...array_values( array_map( $this->getSubject( ... ), $ids->asArray() ) ) );
	}
};
$read = new GetSchemaTable( $index, $lookup, null, static fn ( string $name ) => substr( $name, strpos( $name, ':' ) + 1 ) );
$options = SchemaTableOptions::parse( [ 'filter=FQ1=aewi' ] );
$options->hideFilterForPage = true;
$options->pageSize = 1000;
$query = static fn ( $cursor = null ) => new SubjectSummaryQuery(
	new SchemaName( 'S11' ), '', $options->sort, $options->direction(), $cursor, 1000, true
);
$first = $read->read( $schema, $query(), 'de', 'de', $options );
expect( count( $first['rows'] ), 1000, 'filtered 1,000-row section' );
expect( $first['rows'][999]['id'], 'E1999', 'checkpoint inside the fetched candidate batch' );
$cursor = $options->encodeCursor( 'S11', $first['nextCursor'] );
$next = $read->read( $schema, $query( $options->decodeCursor( 'S11', $cursor ) ), 'de', 'de', $options );
expect( $next['rows'][0]['id'], 'E2001', 'no match lost at the checkpoint' );
expect( count( $next['rows'] ), 103, 'remaining matches' );
expect( $next['nextCursor'], null, 'end of result' );
expect( array_column( $first['columns'], 'key' ), [ 'FN1', 'FK3' ], 'self filter omitted' );
expect( $first['rows'][0]['cells'][1][0], [
	'page' => 'Kategorie:SWS Entität überarbeiten', 'text' => 'SWS Entität überarbeiten',
], 'link label and destination' );
expect( $first['schemaLabel'], 'Vorlage', 'schema label in caption' );
expect( $first['filterLabel'], [ 'field' => 'Quelle', 'value' => 'AufEinWort' ], 'filter caption' );

$options->setOrder( 'field', 'FN1', 'asc' );
$ascending = $read->read( $schema, $query(), 'de', 'de', $options );
expect( $ascending['rows'][0]['id'], 'E2205', 'numeric order crosses source pages' );
expect( $ascending['rows'][999]['id'], 'E207', 'entire result before pagination' );
$options->decodeCursor( 'S11', $options->encodeCursor( 'S11', $ascending['nextCursor'] ) );
$next = $read->read( $schema, $query(), 'de', 'de', $options );
expect( $next['rows'][0]['id'], 'E205', 'global sorted next page' );
$options->offset = 0;
$options->setOrder( 'field', 'FN1', 'desc' );
$descending = $read->read( $schema, $query(), 'de', 'de', $options );
expect( $descending['rows'][0]['id'], 'E1', 'descending numeric order' );
$options->showFilteredColumn = true;
expect( array_column( $read->read( $schema, $query(), 'de', 'de', $options )['columns'], 'key' ),
	[ 'FQ1', 'FN1', 'FK3' ], 'explicit show filtered column' );
$options->showFilteredColumn = false;
$options->hideFilterForPage = false;
expect( array_column( $read->read( $schema, $query(), 'de', 'de', $options )['columns'], 'key' ),
	[ 'FQ1', 'FN1', 'FK3' ], 'ordinary filtered table retains filter column' );
expect( ( new TableOrder( 'de', true ) )->compare( null, 3, 'E1', 'E2' ), 1, 'empty sorts last' );
echo "SWS beta4 global sort, 1000-row pagination, caption and shortened links OK\n";

// Page metadata is independent of the entity name, searched and sorted before pagination.
$pageOptions = SchemaTableOptions::parse( [ 'meta=label,page', 'columns=FQ1' ] );
$pageOptions->pageSize = 1000;
$pageOptions->setOrder( 'meta', 'page', 'asc' );
$pageQuery = static fn () => new SubjectSummaryQuery(
 new SchemaName( 'S11' ), '', $pageOptions->sort, $pageOptions->direction(), null, 1000, true
);
$pageRows = $read->read( $schema, $pageQuery(), 'de', 'de', $pageOptions );
expect( $pageRows['meta'], [ 'label', 'page' ], 'page metadata selectable' );
expect( $pageRows['rows'][0]['page'], 'Vorlage:V1', 'ascending page sort' );
$pageOptions->setOrder( 'meta', 'page', 'desc' );
expect( $read->read( $schema, $pageQuery(), 'de', 'de', $pageOptions )['rows'][0]['page'],
 'Vorlage:V999', 'descending lexical page sort across batches' );
$pageOptions->setColumnFilters( '[ [ "meta", "page", "vorlage:v2205" ] ]' );
$pageRows = $read->read( $schema, $pageQuery(), 'de', 'de', $pageOptions );
expect( array_column( $pageRows['rows'], 'id' ), [ 'E2205' ], 'page filter before pagination' );
$pageOptions->setColumnFilters( '[]' );
$pageOptions->setSearch( 'VORLAGE:V2205' );
expect( array_column( $read->read( $schema, $pageQuery(), 'de', 'de', $pageOptions )['rows'], 'id' ),
 [ 'E2205' ], 'global search includes the visible page column' );
echo "SWS selectable page metadata, sort and search OK\n";
