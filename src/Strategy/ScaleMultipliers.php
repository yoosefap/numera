<?php

namespace Pino\Strategy;

use Pino\Numera;

trait ScaleMultipliers
{
    /**
     * @return list<array{0: string, 1: int}>
     */
    private function scaleMultipliers(Numera $numera, bool $includeThousand = true): array
    {
        $numbers = $numera->dataNumber('numbers');
        $scaleKeys = ['quintillion', 'quadrillion', 'trillion', 'billion', 'million'];

        if ($includeThousand) {
            $scaleKeys[] = 'thousand';
        }

        return array_map(
            static fn(string $key): array => [$key, (int)$numbers[$key]],
            $scaleKeys
        );
    }
}
