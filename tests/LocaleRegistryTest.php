<?php

namespace Pino\Tests;

use PHPUnit\Framework\TestCase;
use Pino\LocaleRegistry;

class LocaleRegistryTest extends TestCase
{
    public function testNormalizeCodeConvertsUnderscoreAndRegionCase(): void
    {
        $this->assertSame('en-US', LocaleRegistry::normalizeCode('en_us'));
        $this->assertSame('fa', LocaleRegistry::normalizeCode('FA'));
    }

    public function testGetParentLocaleForRegionalAndBaseCodes(): void
    {
        $this->assertSame('en', LocaleRegistry::getParentLocale('en-US'));
        $this->assertNull(LocaleRegistry::getParentLocale('en'));
        $this->assertTrue(LocaleRegistry::isRegionalVariant('de-AT'));
        $this->assertFalse(LocaleRegistry::isRegionalVariant('de'));
    }

    public function testMergeLocaleDataDeepMergesValuesAndReplacesMetaShallowly(): void
    {
        $merged = LocaleRegistry::mergeLocaleData(
            [
                'one' => 'one',
                'nested' => ['a' => 1, 'b' => 2],
                'meta' => ['strategy' => 'default', 'label' => 'Base'],
            ],
            [
                'one' => 'uno',
                'nested' => ['b' => 9],
                'meta' => ['label' => 'Override'],
            ]
        );

        $this->assertSame('uno', $merged['one']);
        $this->assertSame(['a' => 1, 'b' => 9], $merged['nested']);
        $this->assertSame(
            ['strategy' => 'default', 'label' => 'Override'],
            $merged['meta']
        );
    }

    public function testValidateTranslationsReportsMissingRequiredKeys(): void
    {
        $missing = LocaleRegistry::validateTranslations(['one' => 'one']);

        $this->assertContains('zero', $missing);
        $this->assertContains('thousand', $missing);
        $this->assertNotContains('one', $missing);
    }

    public function testValidateExtensionTranslationsRequiresMapsForStructuredKeys(): void
    {
        $missing = LocaleRegistry::validateExtensionTranslations([
            'negative' => 'negative',
            'point' => 'point',
            'and' => 'and',
            'ordinals' => 'not-an-array',
            'currencies' => [],
            'units' => [],
            'weekdays' => [],
        ]);

        $this->assertContains('ordinals (must be array)', $missing);
    }
}
