**Translation Guide**
=====================

### Description

Create or extend language packs for Numera. **Every translatable string belongs in `src/lang/{locale}.php`** (for example `src/lang/en.php`, `src/lang/fa.php`).

Non-translatable / registry data lives under `src/data/`:

| File | Purpose |
|------|---------|
| `numbers.php` | Numeric structure (place values) used by strategies |
| `iso639-1.php` | ISO 639-1 code list |
| `regional-locales.php` | Base → region map for BCP 47 variants |
| `regional-labels.php` | Human-readable regional labels |
| `locale-strategies.php` | Recommended `meta.strategy` per locale |
| `weekday-seeds.php` | Reference weekday seeds |

See `src/lang/_schema.php` and `src/lang/en.php` for the full key set (cardinals, v1.2 extensions, and v2.1 reading keys).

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

Validated by `LocaleRegistry::validateExtensionTranslations()`:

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
| weekdays | Map `monday` … `sunday` → localized day names |

**Sample PHP Code**
-------------------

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

English year pairs (`toYear`) use built-in logic in `src/Languages/EnglishStrategy.php`; other locales fall back to cardinal `n2w()`.

### Meta block

Optional `meta` key in the lang file (not exposed via `getTranslates()`):

| Key | Purpose |
|-----|---------|
| `strategy` | `default`, `german`, `french`, or `multiplier_tens` — see below |
| `week_starts_on` | First day for `getWeekdays()` order (`monday`, `saturday`, …) |
| `parent` / `region` / `label` | Regional variant metadata (BCP 47 files) |

```php
'meta' => [
    'strategy' => 'french',
    'week_starts_on' => 'monday',
],
```

### Number strategies

Set `meta.strategy` on the **base** locale (regional files inherit via `LocaleRegistry`). Recommended mapping: `src/data/locale-strategies.php`. Implementation: `src/Strategy/`.

| Strategy | Class | n2w | w2n | Notes |
|----------|-------|-----|-----|-------|
| `default` | `DefaultNumberStrategy` | custom | custom | Place-value English-style |
| `german` | `GermanNumberStrategy` | custom | custom | Inverted tens, `tausend` concat |
| `french` | `FrenchNumberStrategy` | **delegates to default** | custom | Lang maps drive n2w (`seventy` → `soixante-dix`); w2n parses vigesimal compounds |
| `multiplier_tens` | `MultiplierTensNumberStrategy` | **delegates to default** | custom | Treats `{digit} {ten}` as ×10 (e.g. Indonesian) |

When adding a strategy locale:

1. Set `meta.strategy` in `src/lang/{code}.php`.
2. List the base code under the matching key in `src/data/locale-strategies.php`.
3. Ensure cardinal/tens keys produce correct n2w output (especially for french / multiplier_tens).
4. Add or extend round-trips in `tests/SpecialStrategyTest.php`.

### Regional variants (BCP 47)

Regional files only store overrides; `LocaleRegistry::loadLocaleFile()` merges parent → child (`array_replace_recursive`, with `meta` shallow-merged).

1. Add the region to `src/data/regional-locales.php` under the base code.
2. Create `src/lang/{base}-{REGION}.php` (e.g. `en-US.php`) with `meta.parent`, `meta.region`, and only keys that differ.
3. Optional: label in `src/data/regional-labels.php`.

```php
<?php
// src/lang/en-US.php — inherits en.php
return [
    'meta' => [
        'parent' => 'en',
        'region' => 'US',
        'label' => 'English (United States)',
    ],
];
```

Codes normalize as `en-US` (lowercase language, uppercase region). `Numera::init('en_US')` works the same via `LocaleRegistry::normalizeCode()`.

### Validation checklist

```php
use Pino\LocaleRegistry;

$locale = 'xx'; // your code
$data = LocaleRegistry::loadLocaleFile($locale);
$translations = LocaleRegistry::getTranslations($locale);

LocaleRegistry::validateTranslations($translations ?? []);
LocaleRegistry::validateExtensionTranslations($translations ?? []);
LocaleRegistry::getStrategyName($locale);
```

Run the suite after lang changes: `vendor/bin/phpunit` (PHP 8.1+). Coverage for regional merge: `tests/RegionalLocaleTest.php`, `tests/LocaleCoverageTest.php`.
