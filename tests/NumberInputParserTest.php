<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\Support\DigitNormalizer;
use Pino\Support\NumberInputParser;
use Pino\Support\ParsedNumber;

class NumberInputParserTest extends TestCase
{
    #[DataProvider('emptyInputProvider')]
    public function testParseEmptyInputReturnsZeroWithoutDecimal(string $input): void
    {
        $parsed = NumberInputParser::parse($input);

        $this->assertFalse($parsed->isNegative);
        $this->assertSame(0, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
        $this->assertFalse($parsed->hasDecimal());
    }

    public static function emptyInputProvider(): array
    {
        return [
            [''],
            ['-'],
        ];
    }

    public function testParseNegativeInteger(): void
    {
        $parsed = NumberInputParser::parse('-42');

        $this->assertTrue($parsed->isNegative);
        $this->assertSame(42, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
        $this->assertFalse($parsed->hasDecimal());
    }

    #[DataProvider('localizedDecimalProvider')]
    public function testParseLocalizedDecimalFormats(string $input, int $integerPart, string $decimalDigits): void
    {
        $parsed = NumberInputParser::parse($input);

        $this->assertFalse($parsed->isNegative);
        $this->assertSame($integerPart, $parsed->integerPart);
        $this->assertSame($decimalDigits, $parsed->decimalDigits);
        $this->assertTrue($parsed->hasDecimal());
    }

    public static function localizedDecimalProvider(): array
    {
        return [
            ['1.234,56', 1234, '56'],
            ["1'234.56", 1234, '56'],
            ['1_234.50', 1234, '50'],
            ['۱۲۳۴.۵۶', 1234, '56'],
            ['١٢٣٤.٥٦', 1234, '56'],
            ['2,5', 2, '5'],
        ];
    }

    public function testParseSingleCommaThousandsGroupIsNotDecimal(): void
    {
        $parsed = NumberInputParser::parse('1,234');

        $this->assertFalse($parsed->isNegative);
        $this->assertSame(1234, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
        $this->assertFalse($parsed->hasDecimal());
    }

    public function testParseSingleDotThousandsGroupIsNotDecimal(): void
    {
        $parsed = NumberInputParser::parse('1.234');

        $this->assertFalse($parsed->isNegative);
        $this->assertSame(1234, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
        $this->assertFalse($parsed->hasDecimal());
    }

    public function testParseMixedSeparatorsPreferLastDecimalMark(): void
    {
        $usStyle = NumberInputParser::parse('1,234.56');
        $this->assertSame(1234, $usStyle->integerPart);
        $this->assertSame('56', $usStyle->decimalDigits);

        $euStyle = NumberInputParser::parse('1.234,56');
        $this->assertSame(1234, $euStyle->integerPart);
        $this->assertSame('56', $euStyle->decimalDigits);
    }

    public function testParseStripsSpacesAndNbsp(): void
    {
        $parsed = NumberInputParser::parse("1\u{00A0}234.5");

        $this->assertSame(1234, $parsed->integerPart);
        $this->assertSame('5', $parsed->decimalDigits);
    }

    #[DataProvider('nonFiniteFloatProvider')]
    public function testParseNonFiniteFloatsNormalizeToZero(float $input): void
    {
        $parsed = NumberInputParser::parse($input);

        $this->assertFalse($parsed->isNegative);
        $this->assertSame(0, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
        $this->assertFalse($parsed->hasDecimal());
    }

    public static function nonFiniteFloatProvider(): array
    {
        return [
            [NAN],
            [INF],
            [-INF],
        ];
    }

    public function testParsedNumberReportsDecimalOnlyWhenDigitsArePresent(): void
    {
        $integer = new ParsedNumber(false, 10, '');
        $decimal = new ParsedNumber(false, 10, '05');

        $this->assertFalse($integer->hasDecimal());
        $this->assertTrue($decimal->hasDecimal());
    }

    public function testDigitNormalizerMapsPersianAndArabicIndicDigits(): void
    {
        $this->assertTrue(DigitNormalizer::containsPersianOrArabicDigits('۰۹'));
        $this->assertTrue(DigitNormalizer::containsPersianOrArabicDigits('٠٩'));
        $this->assertFalse(DigitNormalizer::containsPersianOrArabicDigits('09'));
        $this->assertSame('09', DigitNormalizer::toAsciiDigits('۰۹'));
        $this->assertSame('09', DigitNormalizer::toAsciiDigits('٠٩'));
    }

    public function testDetectFormatDelegatesToInputFormatDetector(): void
    {
        $this->assertSame('european', NumberInputParser::detectFormat('1.234.567,89'));
        $this->assertSame('swiss', NumberInputParser::detectFormat("1'234'567.89"));
        $this->assertSame('persian', NumberInputParser::detectFormat('۱۲۳۴'));
        $this->assertSame('underscore', NumberInputParser::detectFormat('1_000_000'));
        $this->assertSame('default', NumberInputParser::detectFormat('1234.56'));
    }
}
