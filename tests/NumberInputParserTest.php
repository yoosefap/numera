<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\Support\NumberInputParser;

class NumberInputParserTest extends TestCase
{
    #[DataProvider('numericInputProvider')]
    public function testParsePreservesIntegerDecimalAndSign(
        int|float|string $input,
        bool $isNegative,
        int $integerPart,
        string $decimalDigits
    ): void {
        $parsed = NumberInputParser::parse($input);

        $this->assertSame($isNegative, $parsed->isNegative);
        $this->assertSame($integerPart, $parsed->integerPart);
        $this->assertSame($decimalDigits, $parsed->decimalDigits);
    }

    public static function numericInputProvider(): array
    {
        return [
            'european grouped decimal' => ['1.234.567,89', false, 1234567, '89'],
            'us grouped decimal' => ['1,234.56', false, 1234, '56'],
            'ambiguous dot thousands' => ['1.234', false, 1234, ''],
            'dot decimal' => ['1.23', false, 1, '23'],
            'comma decimal' => ['1,23', false, 1, '23'],
            'comma thousands' => ['1,234', false, 1234, ''],
            'negative european decimal' => ['-1.234,56', true, 1234, '56'],
            'underscore thousands' => ['1_000_000', false, 1000000, ''],
            'empty string' => ['', false, 0, ''],
            'bare minus' => ['-', false, 0, ''],
            'nan float' => [NAN, false, 0, ''],
            'infinite float' => [INF, false, 0, ''],
        ];
    }
}
