<?php

namespace Pino\Tests;

use PHPUnit\Framework\TestCase;
use Pino\Numera;

class YearTest extends TestCase
{
    public function testEnglish1999(): void
    {
        $this->assertSame('nineteen ninety-nine', Numera::init('en')->toYear(1999));
    }

    public function testEnglish2000(): void
    {
        $this->assertSame('two thousand', Numera::init('en')->toYear(2000));
    }

    public function testEnglish2005(): void
    {
        $this->assertSame('two thousand and five', Numera::init('en')->toYear(2005));
    }

    public function testEnglish2024(): void
    {
        $this->assertSame('twenty twenty-four', Numera::init('en')->toYear(2024));
    }

    public function testPersianUsesCardinal(): void
    {
        $year = 1402;
        $this->assertSame(
            Numera::init('fa')->n2w($year),
            Numera::init('fa')->toYear($year)
        );
    }

    public function testEnglishCenturyBoundaries(): void
    {
        $this->assertSame('nineteen hundred', Numera::init('en')->toYear(1900));
        $this->assertSame('eleven hundred', Numera::init('en')->toYear(1100));
        $this->assertSame('eighteen hundred', Numera::init('en')->toYear(1800));
    }

    public function testEnglishYearPairReadingInsideSupportedRange(): void
    {
        $this->assertSame('ten one', Numera::init('en')->toYear(1001));
        $this->assertSame('twenty ten', Numera::init('en')->toYear(2010));
    }

    public function testEnglishOutsideSpokenYearRangeUsesCardinal(): void
    {
        $this->assertSame(
            Numera::init('en')->n2w(999),
            Numera::init('en')->toYear(999)
        );
        $this->assertSame(
            Numera::init('en')->n2w(2100),
            Numera::init('en')->toYear(2100)
        );
        $this->assertSame(
            Numera::init('en')->n2w(-50),
            Numera::init('en')->toYear(-50)
        );
    }

    public function testEnglishRegionalLocaleUsesYearPairs(): void
    {
        $this->assertSame(
            'nineteen ninety-nine',
            Numera::init('en-GB')->toYear(1999)
        );
    }

    public function testAliasN2y(): void
    {
        $n = Numera::init('en');
        $this->assertSame($n->toYear(2024), $n->n2y(2024));
    }
}
