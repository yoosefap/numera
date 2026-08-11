<?php

namespace Pino\Tests;

use PHPUnit\Framework\TestCase;
use Pino\Numera;
use Pino\Support\LocaleTranslator;

class CrossLocaleTest extends TestCase
{
    public function testPersianNumberToEnglish(): void
    {
        $result = Numera::init('fa')->translateTo('en', 'دویست و یک');
        $this->assertSame('two hundred one', $result);
    }

    public function testEnglishNumberToPersian(): void
    {
        $result = Numera::init('en')->translateTo('fa', 'two hundred one');
        $this->assertSame('دویست و یک', $result);
    }

    public function testPersianWeekdayToEnglish(): void
    {
        $this->assertSame('saturday', Numera::init('fa')->translateTo('en', 'شنبه'));
    }

    public function testEnglishWeekdayToPersian(): void
    {
        $this->assertSame('دوشنبه', Numera::init('en')->translateTo('fa', 'monday'));
    }

    public function testStaticTranslatorBetween(): void
    {
        $translator = LocaleTranslator::between('fa', 'en');
        $this->assertSame('saturday', $translator->translate('شنبه'));
        $this->assertSame('two hundred one', $translator->translate('دویست و یک'));
    }

    public function testT2tAlias(): void
    {
        $this->assertSame(
            'دویست و یک',
            Numera::init('en')->t2t('two hundred one', 'fa')
        );
    }

    public function testNegativeNumberCrossLocale(): void
    {
        $this->assertSame(
            'negative five hundred',
            Numera::init('fa')->translateTo('en', 'منفی پانصد')
        );
    }

    public function testDecimalCrossLocale(): void
    {
        $this->assertSame(
            'three point one four',
            Numera::init('fa')->translateTo('en', 'سه ممیز یک چهار')
        );
    }

    public function testGermanToEnglish(): void
    {
        $deWords = Numera::init('de')->n2w(42);
        $this->assertSame('forty-two', Numera::init('de')->translateTo('en', $deWords));
    }

    public function testSameLocaleReturnsInput(): void
    {
        $this->assertSame('شنبه', Numera::init('fa')->translateTo('fa', 'شنبه'));
    }

    public function testUnknownTargetLocaleThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Numera::init('fa')->translateTo('xx-YY', 'یک');
    }

    public function testUnknownSourceLocaleThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown source locale');
        LocaleTranslator::between('xx', 'en')->translate('one');
    }

    public function testEmptyWordsReturnEmptyString(): void
    {
        $this->assertSame('', LocaleTranslator::between('en', 'fa')->translate(''));
        $this->assertSame('', LocaleTranslator::between('en', 'fa')->translate('   '));
    }

    public function testNegativeDecimalCrossLocale(): void
    {
        $this->assertSame(
            'منفی سه ممیز یک چهار',
            Numera::init('en')->translateTo('fa', 'negative three point one four')
        );
        $this->assertSame(
            'negative three point one four',
            Numera::init('de')->translateTo('en', Numera::init('de')->n2w(-3.14))
        );
    }

    public function testRegionalLocaleCodesNormalize(): void
    {
        $translator = LocaleTranslator::between('EN-US', 'FA');
        $this->assertSame('en-US', $translator->getSourceLocale());
        $this->assertSame('fa', $translator->getTargetLocale());
        $this->assertSame('دوشنبه', $translator->translate('monday'));
    }

    public function testTranslatorToHelper(): void
    {
        $translator = Numera::init('en')->translatorTo('fa');
        $this->assertInstanceOf(LocaleTranslator::class, $translator);
        $this->assertSame('en', $translator->getSourceLocale());
        $this->assertSame('fa', $translator->getTargetLocale());
        $this->assertSame('دویست و یک', $translator->translate('two hundred one'));
    }

    public function testRoundTripNumberAndWeekday(): void
    {
        $en = 'two hundred one';
        $fa = Numera::init('en')->translateTo('fa', $en);
        $this->assertSame($en, Numera::init('fa')->translateTo('en', $fa));

        $weekdayFa = 'شنبه';
        $weekdayEn = Numera::init('fa')->translateTo('en', $weekdayFa);
        $this->assertSame($weekdayFa, Numera::init('en')->translateTo('fa', $weekdayEn));
    }

    public function testWeekdayKeyFromWord(): void
    {
        $fa = Numera::init('fa');
        $this->assertSame('saturday', $fa->weekdayKeyFromWord('شنبه'));
        $this->assertSame('monday', Numera::init('en')->weekdayKeyFromWord('monday'));
        $this->assertNull(Numera::init('en')->weekdayKeyFromWord(''));
        $this->assertNull(Numera::init('en')->weekdayKeyFromWord('notaday'));
    }
}
