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
        $this->assertSame('de-AT', LocaleRegistry::normalizeCode(' De_at '));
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

    public function testLoadLocaleFileMergesRegionalVariantOverParent(): void
    {
        $base = LocaleRegistry::loadLocaleFile('en');
        $regional = LocaleRegistry::loadLocaleFile('en-US');

        $this->assertIsArray($base);
        $this->assertIsArray($regional);
        $this->assertSame($base['one'], $regional['one']);
        $this->assertArrayHasKey('meta', $regional);
        $this->assertSame('en', LocaleRegistry::getLocaleMeta('en-US')['parent'] ?? null);
        $this->assertSame('US', LocaleRegistry::getLocaleMeta('en-US')['region'] ?? null);
    }

    public function testGetTranslationsStripsMeta(): void
    {
        $translations = LocaleRegistry::getTranslations('en');

        $this->assertIsArray($translations);
        $this->assertArrayNotHasKey('meta', $translations);
        $this->assertSame([], LocaleRegistry::validateTranslations($translations));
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
        $this->assertContains('weekdays.monday', $missing);
    }

    public function testHasLocaleAndMissingLocaleLookups(): void
    {
        $this->assertTrue(LocaleRegistry::hasLocale('en'));
        $this->assertFalse(LocaleRegistry::hasLocale('xx-YY'));
        $this->assertNull(LocaleRegistry::loadLocaleFile('xx-YY'));
        $this->assertNull(LocaleRegistry::getTranslations('xx-YY'));
        $this->assertSame([], LocaleRegistry::getLocaleMeta('xx-YY'));
    }

    public function testRegionalVariantHelpersAndStrategyName(): void
    {
        $variants = LocaleRegistry::getRegionalVariantsForBase('en');
        $this->assertContains('en-US', $variants);
        $this->assertContains('en-GB', $variants);

        $configured = LocaleRegistry::getConfiguredRegionalLocales();
        $this->assertContains('en-US', $configured);
        $this->assertSame($configured, array_values($configured));
        $this->assertSame($configured, array_values(array_unique($configured)));

        $this->assertContains('en', LocaleRegistry::getAvailableLocales());
        $this->assertContains('negative', LocaleRegistry::getExtensionKeys());
        $this->assertSame(
            LocaleRegistry::getStrategyName('de'),
            LocaleRegistry::getLocaleMeta('de')['strategy'] ?? 'default'
        );
    }
}
