<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\Numera;
use Pino\Support\ParsedWordNumber;
use Pino\Support\WordPhraseParser;

class WordPhraseParserTest extends TestCase
{
    #[DataProvider('weekdayKeyProvider')]
    public function testWeekdayKeyFromWord(string $locale, string $word, ?string $expected): void
    {
        $this->assertSame(
            $expected,
            WordPhraseParser::weekdayKeyFromWord(Numera::init($locale), $word)
        );
    }

    public static function weekdayKeyProvider(): array
    {
        return [
            'empty' => ['en', '', null],
            'whitespace' => ['en', '   ', null],
            'unknown' => ['en', 'notaday', null],
            'english canonical key' => ['en', 'monday', 'monday'],
            'english label case' => ['en', 'Tuesday', 'tuesday'],
            'english padded' => ['en', '  FRIDAY  ', 'friday'],
            'persian label' => ['fa', 'شنبه', 'saturday'],
            'persian friday' => ['fa', 'جمعه', 'friday'],
        ];
    }

    public function testParseNumberEmptyReturnsZero(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), '');

        $this->assertSame(0, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
        $this->assertFalse($parsed->isNegative);
        $this->assertFalse($parsed->hasDecimal());
        $this->assertSame(0, $parsed->toNumericValue());
    }

    public function testParseNumberNegativeInteger(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), 'negative forty-two');

        $this->assertSame(42, $parsed->integerPart);
        $this->assertTrue($parsed->isNegative);
        $this->assertSame(-42, $parsed->toNumericValue());
    }

    public function testParseNumberDecimalDigits(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), 'three point one four');

        $this->assertSame(3, $parsed->integerPart);
        $this->assertSame('14', $parsed->decimalDigits);
        $this->assertTrue($parsed->hasDecimal());
        $this->assertSame('3.14', $parsed->toNumericValue());
    }

    public function testParseNumberNegativeDecimal(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), 'negative three point one four');

        $this->assertSame(3, $parsed->integerPart);
        $this->assertSame('14', $parsed->decimalDigits);
        $this->assertTrue($parsed->isNegative);
        $this->assertSame('-3.14', $parsed->toNumericValue());
    }

    public function testParseNumberLeadingPointUsesZeroInteger(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), 'point five');

        $this->assertSame(0, $parsed->integerPart);
        $this->assertSame('5', $parsed->decimalDigits);
        $this->assertSame('0.5', $parsed->toNumericValue());
    }

    public function testParseNumberTrailingPointHasNoDecimalDigits(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), 'three point');

        $this->assertSame(3, $parsed->integerPart);
        $this->assertSame('', $parsed->decimalDigits);
        $this->assertFalse($parsed->hasDecimal());
        $this->assertSame(3, $parsed->toNumericValue());
    }

    public function testParseNumberPersianDecimal(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('fa'), 'سه ممیز یک چهار');

        $this->assertSame(3, $parsed->integerPart);
        $this->assertSame('14', $parsed->decimalDigits);
        $this->assertSame('3.14', $parsed->toNumericValue());
    }

    public function testParseNumberPreservesLeadingZeroDecimalDigits(): void
    {
        $parsed = WordPhraseParser::parseNumber(Numera::init('en'), 'negative three point zero four');

        $this->assertTrue($parsed->isNegative);
        $this->assertSame(3, $parsed->integerPart);
        $this->assertSame('04', $parsed->decimalDigits);
        $this->assertSame('-3.04', $parsed->toNumericValue());
    }

    public function testParsedWordNumberNegativeDecimalString(): void
    {
        $parsed = new ParsedWordNumber(0, '0', true);

        $this->assertTrue($parsed->hasDecimal());
        $this->assertSame('-0.0', $parsed->toNumericValue());
    }

    public function testNumeraWeekdayKeyFromWordDelegates(): void
    {
        $this->assertSame('monday', Numera::init('en')->weekdayKeyFromWord('monday'));
        $this->assertNull(Numera::init('en')->weekdayKeyFromWord('foobar'));
    }
}
