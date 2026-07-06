**Translation Guide**
=====================
### Description
The Numera translation guide is a comprehensive resource for creating language files for the Numera component. **Every translatable string belongs in `src/lang/{locale}.php`** (for example `src/lang/en.php`, `src/lang/fa.php`). The `src/data/` directory only holds non-translatable data (`numbers.php`, `iso639-1.php`). See `src/lang/_schema.php` and `src/lang/en.php` for a full v1.2 example including ordinals, currencies, and units.

### Numbers

| Key           | English Translation (Camel Case) | Required |
|---------------|----------------------------------|----------|
| zero          | Zero                             | *        |
| one           | One                              | *        |
| two           | Two                              | *        |
| three         | Three                            | *        |
| four          | Four                             | *        |
| five          | Five                             | *        |
| six           | Six                              | *        |
| seven         | Seven                            | *        |
| eight         | Eight                            | *        |
| nine          | Nine                             | *        |
| ten           | Ten                              | *        |
| eleven        | Eleven                           | *        |
| twelve        | Twelve                           | *        |
| thirteen      | Thirteen                         | *        |
| fourteen      | Fourteen                         | *        |
| fifteen       | Fifteen                          | *        |
| sixteen       | Sixteen                          | *        |
| seventeen     | Seventeen                        | *        |
| eighteen      | Eighteen                         | *        |
| nineteen      | Nineteen                         | *        |
| twenty        | Twenty                           | *        |
| thirty        | Thirty                           | *        |
| forty         | Forty                            | *        |
| fifty         | Fifty                            | *        |
| sixty         | Sixty                            | *        |
| seventy       | Seventy                          | *        |
| eighty        | Eighty                           | *        |
| ninety        | Ninety                           | *        |
| one_hundred   | Own Hundred                      | -        |
| two_hundred   | Two Hundred                      | -        |
| three_hundred | Three Hundred                    | -        |
| four_hundred  | Four Hundred                     | -        |
| five_hundred  | Five Hundred                     | -        |
| sex_hundred   | Sex Hundred                      | -        |
| seven_hundred | Seven Hundred                    | -        |
| eight_hundred | Eight Hundred                      | -        |
| nine_hundred  | Nine Hundred                    | -        |

### Units

| Key | English Translation (Camel Case) | Required |
| --- | --- | --- |
| hundred | Hundred | * |
| thousand | Thousand |* |
| million | Million | * |
| billion | Billion |* |
| trillion | Trillion |* |
| quadrillion | Quadrillion |* |
| quintillion | Quintillion |* |

### Separators

| Key | English Translation (Camel Case) | Required |
| --- |----------------------------------|----------|
| between | '&emsp;'                         | -        |
| between.part | ' , '                            | -        |
| between.thousand | '&emsp;'                         | -        |
| between.ten | ' - '                            | -        |
| between.hundred | '&emsp;'                         | -        |
| between.hundred.prefix | '&emsp;'                         | -        |
| between.decimal | ' ' (digit separator in decimals) | -        |

### Extension keys (v1.2+, all in `src/lang/{locale}.php`)

| Key | Description |
| --- | --- |
| negative | Word for minus sign (e.g. `negative`, `منفی`) |
| point | Decimal point word (e.g. `point`, `ممیز`) |
| and | Conjunction for currency phrases (e.g. `and`, `و`) |
| ordinal_suffix | Default ordinal suffix (Persian: `م`) |
| ordinal_suffixes | English-style [th, st, nd, rd, th] |
| ordinal_exceptions | Map of int → ordinal word for 1–20 (and 11–13) |
| ordinals | Map of cardinal key → ordinal word (`one` → `first`) |
| currencies | Nested map per code (`USD`, `EUR`, …) with `main_singular`, `main_plural`, optional `sub_*` |
| units | Map per unit (`kg`, `hour`, …) with `singular` / `plural` |

**Sample PHP Code**
-------------------

Here is an example of how the translation guide can be used in PHP:
```php
<?php
return [
    'zero' => 'Zero',
    'one' => 'One',
    'two' => 'Two',
    // ...
    'hundred' => 'Hundred',
    'thousand' => 'Thousand',
    'million' => 'Million',
    // ...
    'between' => 'Between',
    'between.part' => 'BetweenPart',
];
```

### Optional keys (v2.1+)

For extended reading modes, add these blocks to fully extended locales (see `src/lang/en.php`):

| Block | Used by |
|-------|---------|
| `fractions` | `toFraction()` / `n2f()` — `half`, `quarter`, `third`, `one`, `and`, `article`, `whole_*` |
| `plus` | `toPhone()` — spoken “plus” before country code |
| `dot` | `toIp()` — separator between octets |
| `dash` | `toVersion()` — prerelease separator (e.g. `-beta`) |
| `weekdays` | `toWeekday()`, `getWeekdays()` |
| `currencies`, `units`, `ordinals` | `toCurrency()`, `withUnit()`, `toOrdinal()` |

English year pairs (`toYear`) use built-in logic in `src/Languages/EnglishStrategy.php`; other locales fall back to cardinal `n2w()`.

### Regional variants

Regional locale files use BCP 47-style names: `src/lang/{base}-{REGION}.php`, such as `en-US.php`, `fa-IR.php`, or `de-CH.php`. They are intended for regional overrides, not full duplicate language packs.

To add or edit a regional variant:

1. Ensure the base language file exists, for example `src/lang/en.php`.
2. Add the region subtag to `src/data/regional-locales.php` under the base code.
3. Create `src/lang/{base}-{REGION}.php` with only `meta` and keys that differ from the base.
4. Run the regional and locale coverage tests.

Example meta-only variant:

```php
<?php
return [
    'meta' => [
        'parent' => 'en',
        'region' => 'US',
        'label' => 'English (United States)',
    ],
];
```

Example override:

```php
<?php
return [
    'meta' => [
        'parent' => 'en',
        'region' => 'GB',
        'label' => 'English (United Kingdom)',
    ],
    'currencies' => [
        'GBP' => [
            'main_singular' => 'pound',
            'main_plural' => 'pounds',
            'sub_singular' => 'penny',
            'sub_plural' => 'pence',
        ],
    ],
];
```

`LocaleRegistry` normalizes codes (`en-us` -> `en-US`) and loads the parent before the child. Child translations are merged recursively over the parent, while `meta` is merged one level deep. This means a regional file can override `currencies.GBP` without copying every cardinal, unit, weekday, or ordinal from the base file.

Constraints:

- Every configured regional code in `src/data/regional-locales.php` must have a matching file in `src/lang/`.
- Regional variants inherit the parent's `meta.strategy` and `meta.week_starts_on` unless they override them.
- `weekdays` must contain all seven canonical keys (`monday` through `sunday`) after inheritance.

Useful checks:

```bash
vendor/bin/phpunit tests/RegionalLocaleTest.php tests/LocaleCoverageTest.php
```

### Number strategies

Most locales use `DefaultNumberStrategy`, where place values are parsed by adding translated tokens (`twenty` + `one`, `hundred` * value, then scales). Some languages need a custom parser because their written number order does not fit that model. Set `meta.strategy` in the base language file when a locale needs one.

Supported strategy names:

| Strategy | Current locales | Purpose |
|----------|-----------------|---------|
| `default` or omitted | Most locales | English-style additive place-value parsing. |
| `german` | `de`, inherited by `de-DE`, `de-AT`, `de-CH` | Custom `n2w`, summary, and `w2n` for inverted tens and concatenated forms like `einundzwanzig` and `viertausend`. |
| `french` | `fr`, inherited by `fr-*` | Custom `w2n` for vigesimal 70-99 forms such as `soixante-dix` and `quatre-vingts`; `n2w` still uses default composition and the words in `fr.php`. |
| `multiplier_tens` | `id`, `ms`, `vi`, `jv`, `tl`, `mi`, `sm`, `to`, `ty` | Custom `w2n` for patterns like Indonesian `dua puluh tiga` (`2 * ten + 3`). `n2w` still uses default composition and translated tens words. |

Example:

```php
return [
    'meta' => [
        'strategy' => 'multiplier_tens',
    ],
    'zero' => 'nol',
    'one' => 'satu',
    // ...
];
```

When adding a new strategy:

1. Add a class under `src/Strategy/` that implements `NumberStrategyInterface` or extends `DelegatesDefaultNumberStrategy` when only `w2n` needs customization.
2. Register the strategy name in `StrategyResolver::MAP`.
3. Set `meta.strategy` in the base locale file and update `src/data/locale-strategies.php`.
4. Add round-trip coverage in `tests/SpecialStrategyTest.php` and regional inheritance coverage if variants should share the strategy.

Unknown strategy names fall back to `default`, so tests should assert the expected strategy via `LocaleRegistry::getStrategyName($locale)` before relying on parser behavior.

