<?php

namespace Pino\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pino\Support\InputFormatDetector;

class InputFormatDetectorTest extends TestCase
{
    #[DataProvider('formatProvider')]
    public function testDetectsExpectedFormat(string $input, string $expected): void
    {
        $this->assertSame($expected, InputFormatDetector::detect($input));
    }

    public static function formatProvider(): array
    {
        return [
            'empty defaults' => ['', InputFormatDetector::FORMAT_DEFAULT],
            'european grouped integer' => ['1.234.567', InputFormatDetector::FORMAT_EUROPEAN],
            'european decimal' => ['1.234.567,89', InputFormatDetector::FORMAT_EUROPEAN],
            'swiss decimal dot' => ["1'234'567.89", InputFormatDetector::FORMAT_SWISS],
            'underscore grouped' => ['1_000_000', InputFormatDetector::FORMAT_UNDERSCORE],
            'persian digits' => ['۱۲۳۴.۵۶', InputFormatDetector::FORMAT_PERSIAN],
            'plain decimal' => ['1234.56', InputFormatDetector::FORMAT_DEFAULT],
        ];
    }

    #[DataProvider('normalizationProvider')]
    public function testNormalizesDetectedFormats(string $input, string $expected): void
    {
        $this->assertSame($expected, InputFormatDetector::normalize($input));
    }

    public static function normalizationProvider(): array
    {
        return [
            'empty string' => ['', ''],
            'european grouped integer' => ['1.234.567', '1234567'],
            'european decimal' => ['1.234.567,89', '1234567.89'],
            'swiss decimal dot' => ["1'234'567.89", '1234567.89'],
            'underscore grouped' => ['1_000_000', '1000000'],
            'persian digits' => ['۱۲۳۴.۵۶', '1234.56'],
            'plain decimal' => ['1234.56', '1234.56'],
        ];
    }

    public function testPersianDigitDetectionTakesPriorityOverUnderscores(): void
    {
        $this->assertSame(InputFormatDetector::FORMAT_PERSIAN, InputFormatDetector::detect('۱۲۳_456'));
        $this->assertSame('123_456', InputFormatDetector::normalize('۱۲۳_456'));
    }

    public function testExplicitEuropeanNormalizationRemovesSpaces(): void
    {
        $this->assertSame(
            '1234567.89',
            InputFormatDetector::normalize("1\u{00A0}234 567,89", InputFormatDetector::FORMAT_EUROPEAN)
        );
    }
}
