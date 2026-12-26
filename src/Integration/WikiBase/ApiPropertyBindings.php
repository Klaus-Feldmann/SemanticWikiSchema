<?php
declare(strict_types=1);
namespace AEWI\SWS\Integration\WikiBase;

use MediaWiki\Api\ApiBase;
use WikiBaseBridge\PropertyLookup;

/** SWS owns its field datatype compatibility policy; WBB owns the source lookup. */
final class ApiPropertyBindings extends ApiBase {
    public function execute(): void {
        $this->getMain()->setCacheMode('private');
        if(!IntegrationHooks::available()){$this->dieWithError('sws-source-bridge-unavailable','unavailable');}
        $p=$this->extractRequestParams();
        try {
            $data=PropertyLookup::lookup($this->getContext(),$p);
            if($p['fieldtype']!==null){
                foreach($data['items'] as &$item){$item['compatible']=isset($item['datatype'])?PropertyDatatypePolicy::supports($p['fieldtype'],$item['datatype']):null;}
                unset($item);
            }
            $this->getResult()->addValue(null,$this->getModuleName(),$data);
        } catch(\InvalidArgumentException $e){$this->dieWithError('wbb-property-invalid','invalidinput');}
        catch(\Throwable $e){$this->dieWithError('wbb-property-unavailable','unavailable');}
    }
    public function getAllowedParams(): array {
        if(!IntegrationHooks::available()){return [];}
        return PropertyLookup::allowedParams($this->getLanguage()->getCode())+['fieldtype'=>[self::PARAM_TYPE=>'string',self::PARAM_DFLT=>null]];
    }
    public function isWriteMode(): bool{return false;}
}
