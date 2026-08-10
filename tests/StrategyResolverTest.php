<?php

namespace Pino\Tests;

use PHPUnit\Framework\TestCase;
use Pino\LocaleRegistry;
use Pino\Strategy\DefaultNumberStrategy;
use Pino\Strategy\FrenchNumberStrategy;
use Pino\Strategy\GermanNumberStrategy;
use Pino\Strategy\MultiplierTensNumberStrategy;
use Pino\Strategy\StrategyResolver;

class StrategyResolverTest extends TestCase
{
    public function testResolveWithoutMetaDoesNotAutoLoadLocaleStrategy(): void
    {
        $strategy = StrategyResolver::resolve('fr');

        $this->assertInstanceOf(DefaultNumberStrategy::class, $strategy);
        $this->assertSame(StrategyResolver::DEFAULT, StrategyResolver::strategyName('fr'));
    }

    public function testResolveWithLocaleMetaSelectsDeclaredStrategy(): void
    {
        $fr = StrategyResolver::resolve('fr', LocaleRegistry::getLocaleMeta('fr'));
        $de = StrategyResolver::resolve('de', LocaleRegistry::getLocaleMeta('de'));
        $id = StrategyResolver::resolve('id', LocaleRegistry::getLocaleMeta('id'));

        $this->assertInstanceOf(FrenchNumberStrategy::class, $fr);
        $this->assertInstanceOf(GermanNumberStrategy::class, $de);
        $this->assertInstanceOf(MultiplierTensNumberStrategy::class, $id);
    }

    public function testUnknownStrategyNameFallsBackToDefault(): void
    {
        $this->assertSame(
            StrategyResolver::DEFAULT,
            StrategyResolver::strategyName('xx', ['strategy' => 'not-a-real-strategy'])
        );
        $this->assertSame(
            StrategyResolver::DEFAULT,
            StrategyResolver::strategyName('xx', ['strategy' => ''])
        );
    }

    public function testRegionalLocaleInheritsParentStrategyViaMetaLookup(): void
    {
        $this->assertSame(
            StrategyResolver::FRENCH,
            StrategyResolver::strategyName('fr-FR', LocaleRegistry::getLocaleMeta('fr-FR'))
        );
        // Regional tags without explicit meta still inherit via parent meta lookup.
        $this->assertSame(
            StrategyResolver::FRENCH,
            StrategyResolver::strategyName('fr-FR')
        );
        $this->assertTrue(StrategyResolver::isFrench('fr-CA', LocaleRegistry::getLocaleMeta('fr-CA')));
        $this->assertTrue(StrategyResolver::isGerman('de-AT', LocaleRegistry::getLocaleMeta('de-AT')));
        $this->assertTrue(
            StrategyResolver::isMultiplierTens('id', LocaleRegistry::getLocaleMeta('id'))
        );
        $this->assertTrue(
            StrategyResolver::usesCustomNumberStrategy('id', LocaleRegistry::getLocaleMeta('id'))
        );
        $this->assertFalse(
            StrategyResolver::usesCustomNumberStrategy('en', LocaleRegistry::getLocaleMeta('en'))
        );
    }
}
