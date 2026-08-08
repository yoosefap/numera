<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\CurrencyConfig;
use Pino\Numera;
use Pino\Support\DigitNormalizer;
use Pino\Support\InputFormatDetector;
use Pino\Support\WeekdayHelper;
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

    public function testInputFormatDetectorSwissKeepsCommaDecimal(): void
    {
        $input = "1'234'567,89";

        $this->assertSame(InputFormatDetector::FORMAT_SWISS, InputFormatDetector::detect($input));
        // Swiss normalize strips apostrophes only; comma decimal is left for the parser.
        $this->assertSame('1234567,89', InputFormatDetector::normalize($input));
    }

    public function testInputFormatDetectorEuropeanIrregularDotCommaBranch(): void
    {
        $input = '12.34.567,8';

        $this->assertSame(InputFormatDetector::FORMAT_EUROPEAN, InputFormatDetector::detect($input));
        $this->assertSame('1234567.8', InputFormatDetector::normalize($input));
    }

    public function testInputFormatDetectorExplicitEuropeanStripsSpacesAndNbsp(): void
    {
        $this->assertSame(
            '1234567.89',
            InputFormatDetector::normalize('1 234 567,89', InputFormatDetector::FORMAT_EUROPEAN)
        );
        $this->assertSame(
            '1234567.89',
            InputFormatDetector::normalize("1\u{00A0}234\u{00A0}567,89", InputFormatDetector::FORMAT_EUROPEAN)
        );
    }

    public function testInputFormatDetectorEmptyInputIsDefault(): void
    {
        $this->assertSame(InputFormatDetector::FORMAT_DEFAULT, InputFormatDetector::detect(''));
        $this->assertSame(InputFormatDetector::FORMAT_DEFAULT, InputFormatDetector::detect('   '));
    }

    public function testCurrencyConfigZeroDecimalCodes(): void
    {
        foreach (['IRR', 'irr', 'IRT', 'irt'] as $code) {
            $this->assertTrue(CurrencyConfig::exists($code));
        }

        $irr = CurrencyConfig::get('irr');
        $this->assertSame(0, $irr['decimals']);
        $this->assertFalse($irr['has_sub_unit']);
        $this->assertSame('rial', $irr['main_singular']);
        $this->assertSame('', $irr['sub_singular']);

        $irt = CurrencyConfig::get('IRT');
        $this->assertSame(0, $irt['decimals']);
        $this->assertFalse($irt['has_sub_unit']);
        $this->assertSame('toman', $irt['main_singular']);
        $this->assertContains('IRR', CurrencyConfig::supportedCodes());
        $this->assertContains('IRT', CurrencyConfig::supportedCodes());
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
        $this->assertContains('year', UnitConfig::supportedUnits());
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

    #[DataProvider('invalidWeekdayProvider')]
    public function testWeekdayHelperRejectsOutOfRangeAndUnknownKeys(int|string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);
        WeekdayHelper::resolveKey($input);
    }

    public static function invalidWeekdayProvider(): array
    {
        return [
            [8],
            [-1],
            ['08'],
            [''],
            ['notaday'],
            ['9'],
        ];
    }

    public function testWeekdayHelperMissingKeysReportsEmptyNonStringValues(): void
    {
        $this->assertSame(
            [
                'weekdays.monday',
                'weekdays.tuesday',
                'weekdays.wednesday',
                'weekdays.thursday',
                'weekdays.friday',
                'weekdays.saturday',
                'weekdays.sunday',
            ],
            WeekdayHelper::missingKeys([])
        );

        $this->assertSame(
            [
                'weekdays.tuesday',
                'weekdays.wednesday',
                'weekdays.thursday',
                'weekdays.friday',
                'weekdays.saturday',
                'weekdays.sunday',
            ],
            WeekdayHelper::missingKeys([
                'monday' => 'Mon',
                'tuesday' => 123,
                'wednesday' => '',
            ])
        );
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

    public function testGetWeekdaysUnorderedUsesCanonicalMondayFirstKeys(): void
    {
        $this->assertSame(
            WeekdayHelper::KEYS,
            array_keys(Numera::init('fa')->getWeekdays(false))
        );
    }
}
