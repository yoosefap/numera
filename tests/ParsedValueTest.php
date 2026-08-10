<?php

namespace Pino\Tests;

use PHPUnit\Framework\TestCase;
use Pino\Support\NumberInputParser;
use Pino\Support\ParsedNumber;
use Pino\Support\ParsedWordNumber;

/**
 * Guards ParsedNumber / ParsedWordNumber after the PHP 8.0 readonly removal,
 * plus parser paths that feed every n2w / currency / cross-locale call.
 */
class ParsedValueTest extends TestCase
{
    public function testParsedNumberHasDecimal(): void
    {
        $withDecimal = new ParsedNumber(true, 3, '14');
        $withoutDecimal = new ParsedNumber(false, 5, '');

        $this->assertTrue($withDecimal->hasDecimal());
        $this->assertFalse($withoutDecimal->hasDecimal());
        $this->assertTrue($withDecimal->isNegative);
        $this->assertSame(3, $withDecimal->integerPart);
        $this->assertSame('14', $withDecimal->decimalDigits);
    }

    public function testParsedWordNumberToNumericValue(): void
    {
        $decimal = new ParsedWordNumber(3, '14', true);
        $integer = new ParsedWordNumber(5, '', true);
        $positive = new ParsedWordNumber(7);

        $this->assertTrue($decimal->hasDecimal());
        $this->assertSame('-3.14', $decimal->toNumericValue());
        $this->assertFalse($integer->hasDecimal());
        $this->assertSame(-5, $integer->toNumericValue());
        $this->assertSame(7, $positive->toNumericValue());
    }

    public function testNumberInputParserHandlesEmptyAndBareMinus(): void
    {
        $empty = NumberInputParser::parse('');
        $minus = NumberInputParser::parse('-');

        $this->assertFalse($empty->isNegative);
        $this->assertSame(0, $empty->integerPart);
        $this->assertSame('', $empty->decimalDigits);
        $this->assertSame($empty->integerPart, $minus->integerPart);
        $this->assertSame($empty->decimalDigits, $minus->decimalDigits);
    }

    public function testNumberInputParserSplitsMixedSeparators(): void
    {
        $us = NumberInputParser::parse('1,250.75');
        $eu = NumberInputParser::parse('1.250,75');

        $this->assertSame(1250, $us->integerPart);
        $this->assertSame('75', $us->decimalDigits);
        $this->assertSame(1250, $eu->integerPart);
        $this->assertSame('75', $eu->decimalDigits);
    }

    public function testNumberInputParserTreatsNanAndInfinityAsZero(): void
    {
        $nan = NumberInputParser::parse(NAN);
        $inf = NumberInputParser::parse(INF);
        $negInf = NumberInputParser::parse(-INF);

        $this->assertSame(0, $nan->integerPart);
        $this->assertSame('', $nan->decimalDigits);
        $this->assertSame(0, $inf->integerPart);
        $this->assertSame('', $inf->decimalDigits);
        $this->assertSame(0, $negInf->integerPart);
        $this->assertSame('', $negInf->decimalDigits);
    }

    public function testNumberInputParserDetectFormatDelegates(): void
    {
        $this->assertSame('european', NumberInputParser::detectFormat('1.234.567,89'));
        $this->assertSame('swiss', NumberInputParser::detectFormat("1'234'567.89"));
        $this->assertSame('persian', NumberInputParser::detectFormat('۱۲۳۴'));
    }

    public function testNumberInputParserStripsNbspBeforeSplit(): void
    {
        $parsed = NumberInputParser::parse("1\u{00A0}234.5");

        $this->assertSame(1234, $parsed->integerPart);
        $this->assertSame('5', $parsed->decimalDigits);
        $this->assertFalse($parsed->isNegative);
    }
}
