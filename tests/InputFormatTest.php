<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\Numera;

class InputFormatTest extends TestCase
{
    public function testDetectFormatEuropean(): void
    {
        $this->assertSame('european', Numera::detectFormat('1.234.567,89'));
    }

    public function testDetectFormatSwiss(): void
    {
        $this->assertSame('swiss', Numera::detectFormat("1'234'567.89"));
    }

    public function testDetectFormatPersianDigits(): void
    {
        $this->assertSame('persian', Numera::detectFormat('۱۲۳۴'));
    }

    public function testDetectFormatUnderscore(): void
    {
        $this->assertSame('underscore', Numera::detectFormat('1_000_000'));
    }

    public function testDetectFormatDefault(): void
    {
        $this->assertSame('default', Numera::detectFormat('1234.56'));
    }

    #[DataProvider('localizedFormatWordsProvider')]
    public function testLocalizedFormatsConvertToExactWords(string $input, string $expected): void
    {
        $n = Numera::init('en');

        $this->assertSame($expected, $n->n2w($input));
    }

    public static function localizedFormatWordsProvider(): array
    {
        return [
            [
                '1.234.567,89',
                'one million, two hundred thirty-four thousand, five hundred sixty-seven point eight nine',
            ],
            [
                "1'234'567.89",
                'one million, two hundred thirty-four thousand, five hundred sixty-seven point eight nine',
            ],
            [
                '۱۲۳۴',
                'one thousand, two hundred thirty-four',
            ],
            [
                '1_000_000',
                'one million',
            ],
        ];
    }
}
