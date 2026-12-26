<?php
use PHPUnit\Framework\TestCase;
use AEWI\SWS\Application\Semantic\FieldValues;
final class DeferredRelationTest extends TestCase {
    private function reader(array $relations, string $type='relation'): FieldValues {
        return new FieldValues(['name'=>'Person','properties'=>[
            ['name'=>'Name','type'=>'text'],
            ['name'=>'Forschung','type'=>$type,'targetSchemas'=>['Forschungsache']],
            ['name'=>'Zahl','type'=>'number'],['name'=>'Wahr','type'=>'boolean'],
        ]],['id'=>'sMain','statements'=>[
            'Name'=>['values'=>['Archelaos']], 'Forschung'=>['values'=>$relations],
            'Zahl'=>['values'=>[0]],'Wahr'=>['values'=>[false]],
        ]],fn()=>throw new RuntimeException('No external fetch or target resolution expected'));
    }
    public function testUnsupportedStructureInTextStillFails(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported scalar');
        $this->reader([['unexpected'=>'array']],'text')->collect();
    }
    public function testDefaultReadContractIsUnchanged(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->reader([['id'=>'rOne','target'=>'sChild']])->collect();
    }
    public function testPreviouslySupportedRelationLabelReadStillWorks(): void {
        $result=$this->reader(['Existing display label'])->collect('Forschung');
        self::assertSame('Existing display label',$result['fields'][0]['values'][0]['value']);
    }
    public function testStructuredUrlIsNotMistakenForRelation(): void {
        $reader=new FieldValues(['name'=>'Person','properties'=>[['name'=>'Quelle','type'=>'url']]],
            ['id'=>'sMain','statements'=>['Quelle'=>['values'=>[['url'=>'https://example.org/?a=1&b=2']]]]],fn()=>[]);
        $field=$reader->collect()['fields'][0];
        self::assertSame('https://example.org/?a=1&b=2',$field['values'][0]['value']);
        self::assertSame('own',$field['status']);
    }
}
