<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\CurrencyConfig;
use Pino\LocaleRegistry;
use Pino\Numera;
use Pino\Strategy\FrenchNumberStrategy;
use Pino\Strategy\StrategyResolver;
use Pino\Support\DigitNormalizer;
use Pino\Support\InputFormatDetector;
use Pino\Support\WeekdayHelper;
use Pino\Support\WordPhraseParser;
use Pino\UnitConfig;

class SupportHelpersTest extends TestCase
{
    public function testDigitNormalizerDetectsPersianAndArabicIndicDigits(): void
    {
        $this->assertTrue(DigitNormalizer::containsPersianOrArabicDigits('۱۲۳'));
        $this->assertTrue(DigitNormalizer::containsPersianOrArabicDigits('٤٥٦'));
        $this->assertFalse(DigitNormalizer::containsPersianOrArabicDigits('123'));
    }

    public function testDigitNormalizerConvertsPersianAndArabicIndicDigits(): void
    {
        $this->assertSame('1234.56', DigitNormalizer::toAsciiDigits('۱۲۳۴.۵۶'));
        $this->assertSame('987', DigitNormalizer::toAsciiDigits('٩٨٧'));
        $this->assertSame('mix 42', DigitNormalizer::toAsciiDigits('mix ۴۲'));
    }

    public function testInputFormatDetectorNormalizeEuropeanAndSwiss(): void
    {
        $this->assertSame(
            '1234567.89',
            InputFormatDetector::normalize('1.234.567,89', InputFormatDetector::FORMAT_EUROPEAN)
        );
        $this->assertSame(
            '1234567.89',
            InputFormatDetector::normalize("1'234'567.89", InputFormatDetector::FORMAT_SWISS)
        );
        $this->assertSame(
            '1000000',
            InputFormatDetector::normalize('1_000_000', InputFormatDetector::FORMAT_UNDERSCORE)
        );
        $this->assertSame(
            '1234',
            InputFormatDetector::normalize('۱۲۳۴', InputFormatDetector::FORMAT_PERSIAN)
        );
    }

    public function testInputFormatDetectorEmptyInputIsDefault(): void
    {
        $this->assertSame(InputFormatDetector::FORMAT_DEFAULT, InputFormatDetector::detect(''));
        $this->assertSame(InputFormatDetector::FORMAT_DEFAULT, InputFormatDetector::detect('   '));
    }

    public function testStrategyResolverFallsBackForUnknownMetaStrategy(): void
    {
        $this->assertSame(
            StrategyResolver::DEFAULT,
            StrategyResolver::strategyName('en', ['strategy' => 'unknown-strategy'])
        );
        $this->assertFalse(StrategyResolver::usesCustomNumberStrategy('en', ['strategy' => 'unknown-strategy']));
    }

    public function testStrategyResolverUsesMetaAndParentInheritance(): void
    {
        $this->assertTrue(StrategyResolver::isFrench('fr', ['strategy' => 'french']));
        $this->assertTrue(StrategyResolver::isGerman('de', ['strategy' => 'german']));
        $this->assertTrue(StrategyResolver::isMultiplierTens('id', ['strategy' => 'multiplier_tens']));
        $this->assertSame('french', LocaleRegistry::getStrategyName('fr-FR'));
        $this->assertInstanceOf(
            FrenchNumberStrategy::class,
            StrategyResolver::resolve('fr', LocaleRegistry::getLocaleMeta('fr'))
        );
    }

    public function testCurrencyConfigIsCaseInsensitiveAndListsSupportedCodes(): void
    {
        $this->assertTrue(CurrencyConfig::exists('usd'));
        $this->assertFalse(CurrencyConfig::exists('XYZ'));
        $this->assertSame(2, CurrencyConfig::get('usd')['decimals']);
        $this->assertContains('IRR', CurrencyConfig::supportedCodes());
    }

    public function testCurrencyConfigRejectsUnknownCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CurrencyConfig::get('XYZ');
    }

    public function testUnitConfigIsCaseInsensitiveAndListsSupportedUnits(): void
    {
        $this->assertTrue(UnitConfig::exists('KG'));
        $this->assertFalse(UnitConfig::exists('lightyear'));
        $this->assertSame('kilogram', UnitConfig::get('KG')['singular']);
        $this->assertContains('hour', UnitConfig::supportedUnits());
    }

    public function testUnitConfigRejectsUnknownUnit(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        UnitConfig::get('lightyear');
    }

    #[DataProvider('weekdayResolveProvider')]
    public function testWeekdayHelperResolveKey(int|string $input, string $expected): void
    {
        $this->assertSame($expected, WeekdayHelper::resolveKey($input));
    }

    public static function weekdayResolveProvider(): array
    {
        return [
            [1, 'monday'],
            [7, 'sunday'],
            [0, 'sunday'],
            ['3', 'wednesday'],
            [' Friday ', 'friday'],
        ];
    }

    public function testWeekdayHelperOrderedKeysRespectsWeekStart(): void
    {
        $this->assertSame(
            ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
            WeekdayHelper::orderedKeys(['week_starts_on' => 'saturday'])
        );
        $this->assertSame(
            WeekdayHelper::KEYS,
            WeekdayHelper::orderedKeys(['week_starts_on' => 'not-a-day'])
        );
    }

    public function testWordPhraseParserWeekdayKeyFromLocalizedLabel(): void
    {
        $this->assertSame('saturday', WordPhraseParser::weekdayKeyFromWord(Numera::init('fa'), 'شنبه'));
        $this->assertSame('monday', WordPhraseParser::weekdayKeyFromWord(Numera::init('en'), 'Monday'));
        $this->assertNull(WordPhraseParser::weekdayKeyFromWord(Numera::init('en'), ''));
        $this->assertNull(WordPhraseParser::weekdayKeyFromWord(Numera::init('en'), 'notaday'));
    }
}
