<?php
declare(strict_types=1);
namespace AEWI\SWS\Domain\Schema { class Schema { public function __construct(private array $settings, private string $type='text'){} public function getProperty($key){return new class($this->settings,$this->type){public function __construct(private array $settings,private string $type){} public function getPropertyType(){return $this->type;} public function getWikiLink(){return $this->settings;}};} } }
namespace AEWI\SWS\EntryPoints { class FieldPageLinks {} }
namespace MediaWiki\Permissions { class Authority { public function authorizeRead($right,$target){return $target->getText() !== 'Denied';} } }
namespace MediaWiki\Title { class Title { public function __construct(private string $text){} public static function newFromText($text){return str_contains($text,'[')?null:new self($text);} public function isExternal(){return str_starts_with($this->text,'w:');} public function getText(){return $this->text;} public function getLocalURL(){return '/wiki/'.str_replace(' ','_',$this->text);} } }
namespace { require __DIR__.'/../src/EntryPoints/ClassNodeSupplements.php'; $format=new ReflectionMethod(\AEWI\SWS\EntryPoints\ClassNodeSupplements::class,'format'); $links=new \AEWI\SWS\EntryPoints\FieldPageLinks(); $authority=new \MediaWiki\Permissions\Authority();
function check($format,$links,$authority,$settings,$part,$expected,$type='text'){ $result=$format->invoke(null,$part,new \AEWI\SWS\Domain\Schema\Schema($settings,$type),'Field',$links,$authority); if($result!==$expected){throw new \RuntimeException(json_encode([$expected,$result]));} }
$p=['value'=>'Technische Testklasse','origin'=>'own']; $e=['text'=>'Technische Testklasse','url'=>'/wiki/Vermerk:Technische_Testklasse'];
check($format,$links,$authority,['namespace'=>'Vermerk','externalTarget'=>'local'],$p,$e);
check($format,$links,$authority,['values'=>false,'namespace'=>'Vermerk'],$p,['text'=>$p['value'],'url'=>null]);
check($format,$links,$authority,[],$p,['text'=>$p['value'],'url'=>'/wiki/Technische_Testklasse']);
check($format,$links,$authority,[],['value'=>'Denied'],['text'=>'Denied','url'=>null]);
check($format,$links,$authority,[],['value'=>'w:Other'],['text'=>'w:Other','url'=>null]);
check($format,$links,$authority,[],['value'=>'[invalid]'],['text'=>'[invalid]','url'=>null]);
check($format,$links,$authority,[],['value'=>'  '],null);
$external=['value'=>$p['value'],'origin'=>'wikidata','metadata'=>['kind'=>'entity','url'=>'https://www.wikidata.org/wiki/Q5']];
check($format,$links,$authority,['externalTarget'=>'local','namespace'=>'Vermerk'],$external,$e);
check($format,$links,$authority,[],$external,['text'=>$p['value'],'url'=>'https://www.wikidata.org/wiki/Q5']);
check($format,$links,$authority,['values'=>false],$external,['text'=>$p['value'],'url'=>null]);
check($format,$links,$authority,[],['value'=>'https://example.com'],['text'=>'https://example.com','url'=>'https://example.com'],'url');
echo "11 isolated format cases passed\n"; }
