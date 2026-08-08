<?php

namespace Pino\Tests;

use PHPUnit\Framework\TestCase;
use Pino\Numera;

class PhoneTest extends TestCase
{
    public function testInternationalPhone(): void
    {
        $result = Numera::init('en')->toPhone('+1 415 555 0172');
        $this->assertStringContainsString('plus', $result);
        $this->assertStringContainsString('four', $result);
        $this->assertStringContainsString('five', $result);
        $this->assertStringContainsString('zero', $result);
    }

    public function testLocalPhoneWithDashes(): void
    {
        $result = Numera::init('en')->toPhone('021-8834-1100');
        $this->assertStringContainsString('zero', $result);
        $this->assertStringContainsString('eight', $result);
        $this->assertStringContainsString('one', $result);
    }

    public function testPersianDigitsInPhone(): void
    {
        $result = Numera::init('en')->toPhone('۰۲۱-۸۸۳۴');
        $this->assertStringContainsString('zero', $result);
        $this->assertStringContainsString('eight', $result);
    }

    public function testAliasN2p(): void
    {
        $n = Numera::init('en');
        $phone = '021-8834';
        $this->assertSame($n->toPhone($phone), $n->n2p($phone));
    }

    public function testInternationalPhoneExactGrouping(): void
    {
        $this->assertSame(
            'plus, one, four one five, five five five, zero one seven two',
            Numera::init('en')->toPhone('+1 415 555 0172')
        );
    }

    public function testLocalPhoneExactGrouping(): void
    {
        $this->assertSame(
            'zero two one, eight eight three four, one one zero zero',
            Numera::init('en')->toPhone('021-8834-1100')
        );
    }

    public function testParenthesesAreGroupSeparators(): void
    {
        $this->assertSame(
            'plus, nine eight, zero two one, eight eight three four',
            Numera::init('en')->toPhone('+98 (021) 8834')
        );
    }

    public function testCamelCasePhoneExact(): void
    {
        $this->assertSame(
            'Plus, One, Four One Five',
            Numera::init('en')->setCamelCase(true)->toPhone('+1 415')
        );
    }

    public function testPlusOnlyAndEmptyPhone(): void
    {
        $n = Numera::init('en');
        $this->assertSame('plus', $n->toPhone('+'));
        $this->assertSame('', $n->toPhone(''));
        $this->assertSame('', $n->toPhone('abc'));
    }

    public function testPersianLocalePlusWord(): void
    {
        $result = Numera::init('fa')->toPhone('+98 21');
        $this->assertStringStartsWith('مثبت', $result);
        $this->assertStringContainsString('نه', $result);
        $this->assertStringContainsString('هشت', $result);
    }
}
