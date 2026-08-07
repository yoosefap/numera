<?php

namespace Pino\Tests;

use PHPUnit\Framework\TestCase;
use Pino\Numera;

class UtilityReadingTest extends TestCase
{
    public function testToIp(): void
    {
        $result = Numera::init('en')->toIp('192.168.1.1');
        $this->assertStringContainsString('ninety-two', $result);
        $this->assertStringContainsString('sixty-eight', $result);
        $this->assertStringContainsString('dot', $result);
    }

    public function testToIpReadsHundredBandOctetsAsSplitWords(): void
    {
        $this->assertSame(
            'one twenty-seven dot zero dot zero dot one',
            Numera::init('en')->toIp('127.0.0.1')
        );
    }

    public function testToIpReadsTwoHundredBandOctetsAsSplitWords(): void
    {
        $this->assertSame(
            'two fifty-five dot two zero dot one zero dot fifty',
            Numera::init('en')->toIp('255.200.100.50')
        );
    }

    public function testToIpBoundaryAddresses(): void
    {
        $this->assertSame(
            'zero dot zero dot zero dot zero',
            Numera::init('en')->toIp('0.0.0.0')
        );
        $this->assertSame(
            'two fifty-five dot two fifty-five dot two fifty-five dot two fifty-five',
            Numera::init('en')->toIp('255.255.255.255')
        );
    }

    public function testToIpAcceptsArabicIndicDigits(): void
    {
        $this->assertSame(
            Numera::init('en')->toIp('192.168.1.1'),
            Numera::init('en')->toIp('١٩٢.١٦٨.١.١')
        );
    }

    public function testToIpRejectsOutOfRangeOctet(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Numera::init('en')->toIp('256.1.1.1');
    }

    public function testToIpRejectsWrongOctetCount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Numera::init('en')->toIp('1.2.3');
    }

    public function testToIpRejectsEmptyInput(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Numera::init('en')->toIp('');
    }

    public function testToVersionSemver(): void
    {
        $this->assertSame(
            'two point fourteen point zero',
            Numera::init('en')->toVersion('2.14.0')
        );
    }

    public function testToVersionWithPrerelease(): void
    {
        $result = Numera::init('en')->toVersion('1.0.0-beta');
        $this->assertStringContainsString('one', $result);
        $this->assertStringContainsString('dash', $result);
        $this->assertStringContainsString('beta', $result);
    }

    public function testToVersionReadsDottedPrereleaseSegments(): void
    {
        $this->assertSame(
            'one point two point three dash rc point one',
            Numera::init('en')->toVersion('1.2.3-rc.1')
        );
    }

    public function testToVersionPassesThroughNonNumericTokens(): void
    {
        $this->assertSame('abc', Numera::init('en')->toVersion('abc'));
    }

    public function testToVersionAcceptsPersianDigits(): void
    {
        $this->assertSame(
            'two point fourteen point zero',
            Numera::init('en')->toVersion('۲.۱۴.۰')
        );
    }

    public function testToVersionCamelCase(): void
    {
        $this->assertSame(
            'One Point Zero Point Zero Dash Rc',
            Numera::init('en')->setCamelCase(true)->toVersion('1.0.0-rc')
        );
    }

    public function testInvalidIp(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Numera::init('en')->toIp('not-an-ip');
    }

    public function testAliasN2ip(): void
    {
        $n = Numera::init('en');
        $this->assertSame($n->toIp('192.168.1.1'), $n->n2ip('192.168.1.1'));
    }
}
