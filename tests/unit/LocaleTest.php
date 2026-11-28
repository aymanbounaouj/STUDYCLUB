<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class LocaleTest extends TestCase {
 protected function tearDown():void { $_GET=[];$_SESSION=[]; }
 public function testCatalogParity():void {foreach(['en','ar'] as $locale){self::assertSame(array_keys(translation_catalog('fr')),array_keys(translation_catalog($locale)));}}
 public function testArabicDirectionAndNumbers():void {$_SESSION=['locale'=>'ar'];self::assertSame('rtl',locale_direction());self::assertSame('١٢٠',localized_number(120));}
 public function testRejectsPathTraversal():void {$_GET=['lang'=>'../config'];$this->expectException(InvalidSubmission::class);initialize_locale();}
 public function testLinkDropsSecrets():void {$_GET=['id'=>'12','token'=>'secret','q'=>['invalid']];self::assertSame('?id=12&lang=en',locale_link('en'));}
 public function testLocalePersists():void {$_GET=['lang'=>'en'];$_SESSION=[];initialize_locale();$_GET=[];initialize_locale();self::assertSame('en',current_locale());self::assertSame('02/29/2028',localized_date('2028-02-29'));}
 public function testCatalogPlaceholdersMatch():void {foreach(translation_catalog('fr') as $key=>$text){preg_match_all('/\{[a-z_]+\}/',$text,$expected);foreach(['en','ar'] as $locale){preg_match_all('/\{[a-z_]+\}/',translation_catalog($locale)[$key],$actual);self::assertSame($expected[0],$actual[0],$key);}}}
 public function testUserContentIsNotTranslated():void {$_SESSION=['locale'=>'ar'];self::assertSame('<script>untrusted</script>',translated_copy('<script>untrusted</script>'));}
 public function testDisplayStatusDoesNotChangeStoredValue():void {$_SESSION=['locale'=>'en'];$stored='à venir';self::assertSame('Upcoming',localized_event_status($stored));self::assertSame('à venir',$stored);}
 public function testWallTimeIsNotShiftedAcrossLocales():void {$_SESSION=['locale'=>'en'];self::assertSame('03/29/2026 02:30:00',localized_datetime('2026-03-29 02:30:00'));$_SESSION=['locale'=>'fr'];self::assertSame('29/03/2026 02:30:00',localized_datetime('2026-03-29 02:30:00'));}
 public function testInvalidLegacyDatetimeIsPreserved():void {self::assertSame('2026-02-31 10:00:00',localized_datetime('2026-02-31 10:00:00'));}
 public function testRoleDisplayPreservesUnknownStoredValues():void {$_SESSION=['locale'=>'en'];self::assertSame('Supervisor',localized_role('encadrant'));self::assertSame('legacy-role',localized_role('legacy-role'));}
}
