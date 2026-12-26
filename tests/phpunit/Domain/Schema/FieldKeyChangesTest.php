<?php

declare( strict_types = 1 );
namespace AEWI\SWS\Tests\Domain\Schema;
use PHPUnit\Framework\TestCase;
use AEWI\SWS\Domain\Schema\{ FieldKeyChanges, SchemaReference, DuplicateFieldNumbers };
use AEWI\SWS\Domain\Rdf\RdfNamespaces;
use AEWI\SWS\Domain\Identity\SchemaId;

final class FieldKeyChangesTest extends TestCase {
 public function testTransfersValuesNotesAndEverySnapshotLanguageWithoutRewritingText(): void {
  $entity=['schema'=>['id'=>'S1'],'statements'=>['Ort'=>['type'=>'text','value'=>['Ort bleibt Text']],'Andere'=>['type'=>'relation','value'=>['id'=>'R1','target'=>'E3']]],'fieldNotes'=>['Ort'=>'[[Ort]] bleibt Text'], 'sourceSnapshot'=>['languages'=>[]]];
  foreach(['de','en']as$lang) {
   $entry=['lastAttempt'=>['name'=>'Ort','propertyId'=>'P19','values'=>[['value'=>'Ort bleibt Text']]], 'lastSuccess'=>['at'=>'2026-11-13','result'=>['name'=>'Ort','values'=>[['id'=>'Q1']]]]];
   $entity['sourceSnapshot']['languages'][$lang]=['fields'=>['Ort'=>$entry], 'identities'=>['wikidata'=>['id'=>'Q3']]];
  }
  $next=FieldKeyChanges::transfer($entity,[['Ort'=>'N1']]);
  self::assertSame($entity['statements']['Ort'],$next['statements']['N1']);
  self::assertSame('[[Ort]] bleibt Text',$next['fieldNotes']['N1']);
  self::assertSame($entity['statements']['Andere'],$next['statements']['Andere']);
  foreach(['de','en']as$lang){self::assertSame('N1',$next['sourceSnapshot']['languages'][$lang]['fields']['N1']['lastAttempt']['name']);self::assertSame('N1',$next['sourceSnapshot']['languages'][$lang]['fields']['N1']['lastSuccess']['result']['name']);}
  self::assertSame($next,FieldKeyChanges::transfer($next,[['Ort'=>'N1']]));
 }
 public function testDelayedEntityAppliesSeveralChangesOnlyOnceAndAllowsLaterKeyReuse():void {
  $original=['statements'=>['Alt'=>1],'fieldNotes'=>[]];
  $history=[['Alt'=>'N1'],['N1'=>'Z1'],['Z1'=>'Alt']];
  self::assertSame(['statements'=>['Alt'=>1],'fieldNotes'=>[],'fieldKeyVersion'=>3],FieldKeyChanges::transfer($original,$history));
  $current=['statements'=>['N1'=>2],'fieldKeyVersion'=>3];self::assertSame($current,FieldKeyChanges::transfer($current,$history));
 }
 public function testSimultaneousSwapsAreNotSequentialOverwrites():void {
  self::assertSame(['B'=>1,'A'=>2],FieldKeyChanges::transfer(['statements'=>['A'=>1,'B'=>2]],[['A'=>'B','B'=>'A']])['statements']);
 }
 public function testCollisionIsRefusedWithoutChangingOriginal():void {
  $entity=['statements'=>['A'=>1,'B'=>2]];
  try{FieldKeyChanges::transfer($entity,[['A'=>'B']]);self::fail('Overwrite admitted');}catch(\InvalidArgumentException){self::assertSame(['statements'=>['A'=>1,'B'=>2]],$entity);}
 }
 public function testFutureEntityVersionIsRefused():void { $this->expectException(\InvalidArgumentException::class);FieldKeyChanges::transfer(['fieldKeyVersion'=>2],[]); }
 public function testHistoryCannotBeRemovedOrRewritten():void {
  $this->expectException(\InvalidArgumentException::class);FieldKeyChanges::validateEdit(['fieldKeyChanges'=>[['A'=>'B']]],[]);
 }
 public function testOnlyCompatibleExplicitTransfersAreAccepted():void {
  FieldKeyChanges::validateEdit(['propertyDefinitions'=>['A'=>['type'=>'text']]],['propertyDefinitions'=>['Z1'=>['type'=>'text']],'fieldKeyChanges'=>[['A'=>'Z1']]]);
  $this->expectException(\InvalidArgumentException::class);FieldKeyChanges::validateEdit(['propertyDefinitions'=>['A'=>['type'=>'text']]],['propertyDefinitions'=>['Z1'=>['type'=>'number']],'fieldKeyChanges'=>[['A'=>'Z1']]]);
 }
 public function testRdfStaysSchemaScoped():void {
  $one=SchemaReference::identified(new SchemaId('S1'));$two=SchemaReference::identified(new SchemaId('S2'));
  self::assertNotSame(RdfNamespaces::fieldPropertyPath('Has author',$one),RdfNamespaces::fieldPropertyPath('Has_author',$one));
  foreach(['F1','N1','Z1','Klassenzuordnung','Ort:Name']as$key){self::assertNotSame(RdfNamespaces::fieldPropertyPath($key,$one),RdfNamespaces::fieldPropertyPath($key,$two));}
 }

}
