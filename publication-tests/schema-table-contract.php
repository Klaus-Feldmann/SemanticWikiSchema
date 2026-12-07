<?php

declare( strict_types = 1 );

require __DIR__ . '/bootstrap.php';

use AEWI\SWS\Application\Queries\GetSchemaTable\GetSchemaTable;
use AEWI\SWS\Application\SubjectLookup;
use AEWI\SWS\Application\SubjectSummaries\SortDirection;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaries;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummary;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryCursor;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryLookup;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummaryQuery;
use AEWI\SWS\Application\SubjectSummaries\SubjectSummarySort;
use AEWI\SWS\Domain\Identity\LocalizedIdentity;
use AEWI\SWS\Domain\Identity\SchemaId;
use AEWI\SWS\Domain\Schema\Property\SelectOption;
use AEWI\SWS\Domain\Schema\Property\SelectProperty;
use AEWI\SWS\Domain\Schema\Property\TextProperty;
use AEWI\SWS\Domain\Schema\PropertyCore;
use AEWI\SWS\Domain\Schema\PropertyDefinitions;
use AEWI\SWS\Domain\Schema\PropertyName;
use AEWI\SWS\Domain\Schema\Schema;
use AEWI\SWS\Domain\Schema\SchemaName;
use AEWI\SWS\Domain\Schema\SchemaReference;
use AEWI\SWS\Domain\Statement;
use AEWI\SWS\Domain\Subject\StatementList;
use AEWI\SWS\Domain\Subject\Subject;
use AEWI\SWS\Domain\Subject\SubjectId;
use AEWI\SWS\Domain\Subject\SubjectIdList;
use AEWI\SWS\Domain\Subject\SubjectMap;
use AEWI\SWS\Domain\Value\MonolingualText;
use AEWI\SWS\Domain\Value\MonolingualTextValue;
use AEWI\SWS\Domain\Value\StringValue;

function expectSame( mixed $expected, mixed $actual, string $test ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $test . ': ' . var_export( $actual, true ) );
	}
}

$schemaId = new SchemaId( 'S11' );
$identity = new LocalizedIdentity( 'de', [ 'de' => 'Beispiel' ], [ 'en' => 'English description' ] );
$core = new PropertyCore( 'Beschreibung des Feldes', false, null, labels: [ 'de' => 'Text' ] );
$schema = new Schema(
	new SchemaName( 'S11' ), '', new PropertyDefinitions( [
		'F2' => new TextProperty( $core, true, false, null, null ),
		'Quelle' => new SelectProperty( $core, [ new SelectOption( 'q', 'Wikipedia (de)' ) ], false ),
		'Optional' => new TextProperty( $core, true, false, null, null ),
	] ), false, $schemaId, $identity, [ [ 'F1' => 'F2' ] ]
);
$subject = new Subject( new SubjectId( 'E1' ), null, $schema->getReference(), new StatementList( [
	new Statement( new PropertyName( 'F1' ), 'monolingualText',
		new MonolingualTextValue( new MonolingualText( 'Eins', 'de' ), new MonolingualText( 'One', 'en' ) ) ),
	new Statement( new PropertyName( 'Quelle' ), 'select', new StringValue( 'q' ) ),
] ), identity: $identity );
$second = Subject::newSubject( new SubjectId( 'E2' ), null, $schema->getReference() );
$moved = Subject::newSubject( new SubjectId( 'E4' ), null, SchemaReference::identified( new SchemaId( 'S12' ) ) );
$cursor = new SubjectSummaryCursor( SubjectSummarySort::Newest, SortDirection::Descending, null, 'E1' );
$index = new class( $cursor ) implements SubjectSummaryLookup {
	public function __construct( private SubjectSummaryCursor $cursor ) {
	}

	public function getSubjectSummaries( SubjectSummaryQuery $query ): SubjectSummaries {
		expectSame( 'S11', $query->schemaName->getText(), 'schema selection' );
		expectSame( 20, $query->limit, 'row limit' );
		return new SubjectSummaries( array_map(
			static fn ( string $id ) => new SubjectSummary( $id, 'Fallback', true, 'S11', 9, 'Vorlage:Test', '', null ),
			[ 'E2', 'E3', 'E4', 'E1' ]
		), $this->cursor );
	}
};
$lookup = new class( $subject, $second, $moved ) implements SubjectLookup {
	public function __construct( private Subject $first, private Subject $second, private Subject $moved ) {
	}

	public function getSubject( SubjectId $subjectId ): ?Subject {
		throw new LogicException( 'The table must use bulk lookup' );
	}

	public function getSubjects( SubjectIdList $subjectIds ): SubjectMap {
		expectSame( [ 'E2', 'E3', 'E4', 'E1' ], array_values( array_map( static fn ( SubjectId $id ) => $id->text, $subjectIds->asArray() ) ), 'bulk selection' );
		return new SubjectMap( $this->first, $this->second, $this->moved );
	}
};
$table = ( new GetSchemaTable( $index, $lookup ) )->read( $schema, new SubjectSummaryQuery(
	$schema->getName(), '', SubjectSummarySort::Newest, SortDirection::Descending, null, 20
), 'de', 'de' );
expectSame( [ 'F2', 'Quelle', 'Optional' ], array_column( $table['columns'], 'key' ), 'schema column order' );
expectSame( [ 'E2', 'E1' ], array_column( $table['rows'], 'id' ), 'index order and unavailable rows' );
expectSame( [ [], [], [] ], $table['rows'][0]['cells'], 'empty cells' );
expectSame( [ [ 'text' => 'Eins', 'language' => 'de' ], [ 'text' => 'One', 'language' => 'en' ] ],
	$table['rows'][1]['cells'][0], 'multilingual data after field-key transfer' );
expectSame( [ 'Wikipedia (de)' ], $table['rows'][1]['cells'][1], 'select label' );
expectSame( [ 'text' => 'English description', 'language' => 'en' ], $table['rows'][1]['description'], 'metadata fallback language' );
expectSame( $cursor->encode(), $table['nextCursor'], 'cursor passthrough' );
echo "SWS schema table contract OK\n";

$options = \AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions::parse( [
	'columns=Quelle,F2', 'heading=Quelle=Klasse', 'filter=Quelle=q', 'sort=name', 'meta=id,field-ids'
] );
$linkedCore = new PropertyCore( '', false, null, wikiLink: [ 'optionTargets' => [ 'q' => 'Feld:Dokumentation' ] ] );
$linkedSchema = new Schema(
	new SchemaName( 'S11' ), '', new PropertyDefinitions( [
		'F2' => new TextProperty( $core, true, false, null, null ),
		'Quelle' => new SelectProperty( $linkedCore, [ new SelectOption( 'q', 'Dokumentation neu' ) ], true ),
	] ), false, $schemaId, $identity, [ [ 'F1' => 'F2' ] ]
);
$fixtures = [];
for ( $number = 1; $number <= 30; $number++ ) {
	$values = in_array( $number, [ 26, 28, 29 ], true ) ? [ 'anderer-wert', 'q' ] : [ 'anderer-wert' ];
	$fixtures[] = new Subject( new SubjectId( 'E' . $number ), null, $linkedSchema->getReference(), new StatementList( [
		new Statement( new PropertyName( 'Quelle' ), 'select', new StringValue( ...$values ) ),
	] ) );
}
$index = new class implements SubjectSummaryLookup {
	public function getSubjectSummaries( SubjectSummaryQuery $query ): SubjectSummaries {
		expectSame( SubjectSummarySort::Name, $query->sort, 'global name sort passed to index' );
		expectSame( true, $query->continueOnScanLimit, 'filtered traversal preserves index continuation' );
		$start = $query->after === null ? 1 : (int)substr( $query->after->subjectId, 1 ) + 1;
		$end = min( $start + $query->limit - 1, 30 );
		$rows = [];
		for ( $n = $start; $n <= $end; $n++ ) {
			$rows[] = new SubjectSummary( 'E' . $n, 'Name', false, 'S11', $n, 'Vorlage:Test' . $n, '', null );
		}
		return new SubjectSummaries( $rows, $end < 30 ?
			new SubjectSummaryCursor( $query->sort, $query->direction, 'Name', 'E' . $end ) : null );
	}
};
$lookup = new class( new SubjectMap( ...$fixtures ) ) implements SubjectLookup {
	public function __construct( private SubjectMap $subjects ) {
	}
	public function getSubject( SubjectId $subjectId ): ?Subject {
		return $this->subjects->getSubject( $subjectId );
	}
	public function getSubjects( SubjectIdList $subjectIds ): SubjectMap {
		return $this->subjects->onlyWithIds( $subjectIds );
	}
};
$read = new GetSchemaTable( $index, $lookup, static fn ( $reference, ?string $title ) => [ 'page' => 'Feld:' . $reference->localPageKey() ] );
$request = static fn ( $after ) => new SubjectSummaryQuery(
	new SchemaName( 'S11' ), '', $options->sort, $options->direction(), $after, 2
);
$first = $read->read( $linkedSchema, $request( null ), 'de', 'de', $options );
expectSame( [ 'Quelle', 'F2' ], array_column( $first['columns'], 'key' ), 'custom column order' );
expectSame( 'Klasse', $first['columns'][0]['label'], 'local heading' );
expectSame( [], $first['rows'], 'bounded sparse filter can return an empty section' );
expectSame( true, $first['partial'], 'empty section is explicitly incomplete' );
$cursor = $options->encodeCursor( 'S11', $first['nextCursor'] );
$after = $options->decodeCursor( 'S11', $cursor );
$second = $read->read( $linkedSchema, $request( $after ), 'de', 'de', $options );
expectSame( [ 'E26', 'E28' ], array_column( $second['rows'], 'id' ), 'filter spans candidate batches' );
expectSame( [
	'anderer-wert', [ 'text' => 'Dokumentation neu', 'page' => 'Feld:S11-Quelle/q' ],
], $second['rows'][0]['cells'][0], 'multi-value cell preserves linked renamed option' );
expectSame( $second['rows'][0]['cells'][0], $second['rows'][1]['cells'][0], 'same option yields same target' );
$after = $options->decodeCursor( 'S11', $options->encodeCursor( 'S11', $second['nextCursor'] ) );
$third = $read->read( $linkedSchema, $request( $after ), 'de', 'de', $options );
expectSame( [ 'E29' ], array_column( $third['rows'], 'id' ), 'continuation has no duplicated or skipped match' );
expectSame( null, $third['nextCursor'], 'filter genuinely exhausted' );
expectSame( false, $third['partial'], 'exhaustion distinguished from scan budget' );
try {
	$options->decodeCursor( 'S12', $cursor );
	throw new RuntimeException( 'Cross-schema cursor accepted' );
} catch ( InvalidArgumentException ) {
}
try {
	$read->read( $linkedSchema, $request( null ), 'de', 'de',
		\AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions::parse( [ 'filter=Quelle=unknown' ] ) );
	throw new RuntimeException( 'Unknown option accepted' );
} catch ( InvalidArgumentException ) {
}
$extension = json_decode( file_get_contents( dirname( __DIR__ ) . '/extension.json' ), true, flags: JSON_THROW_ON_ERROR );
$namespaces = array_column( $extension['namespaces'], null, 'id' );
expectSame( 'Field', $namespaces[7482]['name'], 'field value namespace' );
expectSame( 'Field_talk', $namespaces[7483]['name'], 'field value talk namespace' );
echo "SWS beta2 options, links, filter pagination and namespace checks OK\n";

$fieldPage = new \AEWI\SWS\Application\FieldPages\FieldPageReference( $schemaId, 'Quelle' );
$optionPage = new \AEWI\SWS\Application\FieldPages\FieldPageReference( $schemaId, 'Quelle', 'q' );
expectSame( 'S11-Quelle', $fieldPage->localPageKey(), 'stable field path' );
expectSame( 'S11-Quelle/q', $optionPage->localPageKey(), 'stable option path' );
expectSame( 'select', $fieldPage->fieldDefinition( $linkedSchema )->getPropertyType(), 'field type comes from schema' );
expectSame( null, ( new \AEWI\SWS\Application\FieldPages\FieldPageReference(
	$schemaId, 'Quelle', 'unknown'
) )->fieldDefinition( $linkedSchema ), 'unknown option cannot create prefilled page' );
expectSame( "{{#sws_field:S11|Quelle}}\n", $fieldPage->preloadWikitext(), 'field page preload' );
expectSame( "{{#sws_field:S11|Quelle|q}}\n\n{{#sws-table:S11|filter=Quelle=q|meta=id,label|sort=name}}\n",
	$optionPage->preloadWikitext(), 'option page preload' );
$unusual = new \AEWI\SWS\Application\FieldPages\FieldPageReference( $schemaId, 'Feld|x', '}}|x=y' );
expectSame( false, str_contains( $unusual->preloadWikitext(), '|x=y' ), 'preload escapes special identifiers' );
expectSame( [ 'Quelle', 'a%b' ], \AEWI\SWS\Application\Queries\GetSchemaTable\SchemaTableOptions::parse(
	[ 'filter=Quelle=a%25b' ]
)->filter, 'encoded option identifiers round-trip' );
echo "SWS field references and page preload contract OK\n";

$otherSchema = new \AEWI\SWS\Application\FieldPages\FieldPageReference( new SchemaId( 'S12' ), 'Quelle', 'q' );
expectSame( 'S12-Quelle/q', $otherSchema->localPageKey(), 'same option and field identifiers in another schema stay distinct' );
