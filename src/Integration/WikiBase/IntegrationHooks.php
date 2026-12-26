<?php
declare(strict_types=1);
namespace AEWI\SWS\Integration\WikiBase;

use MediaWiki\Registration\ExtensionRegistry;
use AEWI\SWS\EntryPoints\SWSRegistrar;
use AEWI\SWS\SWSExtension;
use MediaWiki\Parser\Parser;
use MediaWiki\Output\OutputPage;

final class IntegrationHooks {
    public static function available(): bool {
        return ExtensionRegistry::getInstance()->isLoaded('WikiBaseBridge');
    }
    public static function register(SWSRegistrar $registrar): void {
        if(self::available()){$registrar->addPagePropertyProvider(new WikidataPagePropertyProvider());}
    }
    public static function lua(string $engine,array &$libraries): bool {
        if($engine==='lua'&&self::available()&&SWSExtension::getInstance()->isLuaEnabled()){
            $libraries['mw.swsbase']=ScribuntoLuaLibrary::class;
        }
        return true;
    }
    public static function parser(Parser $parser): void {
        // Existing SWS schema and template content deliberately retains its SWS parser function.
        if(self::available()){$parser->setFunctionHook('sws_wikidata',[\WikiBaseBridge\WikidataRegistration::class,'render']);}
    }
    public static function display(OutputPage $out): void {
        if(self::available()){$out->addJsConfigVars('wgSWSCompleteExport',true);}
    }
}
