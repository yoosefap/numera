<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\Numera;
use Pino\Support\NumberInputParser;
use Pino\Support\ParsedNumber;
use Pino\Support\ParsedWordNumber;
use Pino\Support\WordPhraseParser;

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

    public function testParseNegativeDecimalPreservesDigits(): void
    {
        $parsed = NumberInputParser::parse('-3.14');

        $this->assertTrue($parsed->isNegative);
        $this->assertSame(3, $parsed->integerPart);
        $this->assertSame('14', $parsed->decimalDigits);
        $this->assertTrue($parsed->hasDecimal());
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
            ['٢,٥', 2, '5'],
            ['2,5', 2, '5'],
            ['3.14', 3, '14'],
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

    public function testParseMultiDotGroupingStripsSeparators(): void
    {
        $parsed = NumberInputParser::parse('1.234.567');

        $this->assertSame(1234567, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
    }

    public function testParseWhitespaceAndNbspAreIgnored(): void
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

    public function testDetectFormatDelegatesToInputFormatDetector(): void
    {
        $this->assertSame('european', NumberInputParser::detectFormat('1.234.567,89'));
        $this->assertSame('swiss', NumberInputParser::detectFormat("1'234'567.89"));
        $this->assertSame('persian', NumberInputParser::detectFormat('۱۲۳۴'));
    }

    public function testParsedNumberReportsDecimalOnlyWhenDigitsArePresent(): void
    {
        $integer = new ParsedNumber(false, 10, '');
        $decimal = new ParsedNumber(false, 10, '05');

        $this->assertFalse($integer->hasDecimal());
        $this->assertTrue($decimal->hasDecimal());
    }

    public function testParsedWordNumberReturnsSignedIntegerWithoutDecimal(): void
    {
        $parsed = new ParsedWordNumber(42, '', true);

        $this->assertFalse($parsed->hasDecimal());
        $this->assertSame(-42, $parsed->toNumericValue());
    }

    public function testParsedWordNumberReturnsSignedDecimalStringAndPreservesZeroDigits(): void
    {
        $parsed = new ParsedWordNumber(3, '04', true);

        $this->assertTrue($parsed->hasDecimal());
        $this->assertSame('-3.04', $parsed->toNumericValue());
    }

    public function testWordPhraseParserBuildsNumericValueForNegativeDecimals(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), 'negative three point zero four');

        $this->assertTrue($parsed->isNegative);
        $this->assertSame(3, $parsed->integerPart);
        $this->assertSame('04', $parsed->decimalDigits);
        $this->assertSame('-3.04', $parsed->toNumericValue());
    }

    public function testWordPhraseParserEmptyPhraseIsZero(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), '   ');

        $this->assertFalse($parsed->isNegative);
        $this->assertSame(0, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
    }
}
