<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class IconSystemTest extends TestCase
{
    public function testEveryPinnedLocalAssetIsPassiveAndIntegrityChecked(): void
    {
        $registry = require __DIR__.'/../../includes/icon-registry.php';
        self::assertNotEmpty($registry);
        $allowedTags = ['svg','path','circle','ellipse','line','polyline','polygon','rect','g'];
        $allowedAttributes = ['class','xmlns','width','height','viewBox','fill','stroke','stroke-width',
            'stroke-linecap','stroke-linejoin','d','cx','cy','r','rx','ry','x','x1','x2','y','y1','y2','points','transform','opacity'];
        foreach ($registry as $name=>$digest) {
            self::assertMatchesRegularExpression('/^[a-z][a-z0-9-]*$/D', $name);
            $file = __DIR__.'/../../assets/icons/lucide/'.$name.'.svg';
            self::assertSame($digest, hash_file('sha256', $file));
            $xml = new DOMDocument();
            self::assertTrue($xml->loadXML((string)file_get_contents($file), LIBXML_NONET));
            self::assertNull($xml->doctype);
            foreach ($xml->getElementsByTagName('*') as $node) {
                self::assertContains($node->localName, $allowedTags);
                foreach ($node->attributes as $attribute) {
                    self::assertContains($attribute->nodeName, $allowedAttributes);
                    self::assertDoesNotMatchRegularExpression('/(?:javascript:|https?:|data:|url\()/i', $attribute->nodeValue);
                }
            }
            $rendered = ui_icon($name);
            self::assertStringContainsString('aria-hidden="true" focusable="false"', $rendered);
            self::assertStringContainsString('stroke="currentColor"', $rendered);
            self::assertStringNotContainsString('<title', $rendered);
            self::assertStringNotContainsString('tabindex', $rendered);
        }
    }

    public static function hostileIdentifiers(): array
    {
        return [['../x'],['/x'],['x.svg'],['https://example.test/icon'],['<svg onload=alert(1)>'],['x" onload="bad'],[''],['unregistered']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('hostileIdentifiers')]
    public function testUnknownIdentifiersFailClosed(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        ui_icon($input);
    }

    public function testUnknownSizeCannotInjectAnAttribute(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ui_icon('x', '" onload="bad');
    }

    public function testOnlyDirectionalGlyphsAreMirroredAndStateMappingIsFixed(): void
    {
        self::assertStringContainsString('icon-directional', ui_icon('arrow-left'));
        self::assertStringNotContainsString('icon-directional', ui_icon('users-round'));
        self::assertStringContainsString('data-icon="clock-3"', ui_application_icon('pending'));
        self::assertStringContainsString('data-icon="circle-check"', ui_application_icon('approved'));
        self::assertStringContainsString('data-icon="circle-x"', ui_application_icon('rejected'));
        self::assertStringContainsString('data-icon="ban"', ui_application_icon('cancelled'));
        self::assertStringContainsString('data-icon="info"', ui_application_icon('<svg onload=bad>'));
        self::assertStringContainsString('data-icon="shield-alert"', ui_error_icon(403));
        self::assertStringContainsString('width="26" height="26"', ui_icon('users-round','metric'));
    }
}
