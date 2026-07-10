<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\Support\NumberInputParser;
use Pino\Support\ParsedWordNumber;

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
        ];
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

    public function testParsedWordNumberReturnsSignedIntegerWithoutDecimal(): void
    {
        $parsed = new ParsedWordNumber(42, '', true);

        $this->assertFalse($parsed->hasDecimal());
        $this->assertSame(-42, $parsed->toNumericValue());
    }

    public function testParsedWordNumberReturnsSignedDecimalString(): void
    {
        $parsed = new ParsedWordNumber(3, '14', true);

        $this->assertTrue($parsed->hasDecimal());
        $this->assertSame('-3.14', $parsed->toNumericValue());
    }
}
