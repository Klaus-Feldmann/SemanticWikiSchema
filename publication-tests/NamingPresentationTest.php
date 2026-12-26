<?php
use PHPUnit\Framework\TestCase;
use AEWI\SWS\Presentation\ExportFileName;

final class NamingPresentationTest extends TestCase {
    public function testDownloadTemplateKeepsIdentityAndEncodesForeignId():void {
        self::assertSame('daten-E123',ExportFileName::fromTemplate('daten-$1','E123','sws-$1'));
        self::assertSame('daten-source%3AQ1',ExportFileName::fromTemplate('daten-$1','source:Q1','sws-$1'));
    }
    /** @dataProvider invalidNames */
    public function testInvalidDownloadTemplatesCannotInjectHeadersOrPaths(string $template):void {
        self::assertSame('sws-entity-E9-data-view',ExportFileName::fromTemplate($template,'E9','sws-entity-$1-data-view'));
    }
    public static function invalidNames():array {
        return [["bad\r\nHeader: $1"],['../$1'],['dir/$1'],['dir\\$1'],['"$1"'],['no-id'],['$1-$1'],['$2'],['$1 space'],[str_repeat('a',121).'$1']];
    }

}
