<?php

namespace App\Support;

use App\Models\HomepageSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

class SeasonalTheme
{
    public const MODE_AUTO = 'auto';

    public const SPRING = 'spring';

    public const SUMMER = 'summer';

    public const AUTUMN = 'autumn';

    public const WINTER = 'winter';

    /** @var list<string> */
    public const SEASONS = [
        self::SPRING,
        self::SUMMER,
        self::AUTUMN,
        self::WINTER,
    ];

    /** @var list<string> */
    public const MODES = [
        self::MODE_AUTO,
        self::SPRING,
        self::SUMMER,
        self::AUTUMN,
        self::WINTER,
    ];

    public const TIMEZONE = 'Europe/London';

    /**
     * Resolve the active season from saved club settings (with optional admin
     * override) or automatically from the current UK astronomical season.
     */
    public static function active(?HomepageSetting $settings = null, ?CarbonInterface $at = null): string
    {
        if ($settings === null) {
            try {
                $settings = HomepageSetting::current();
            } catch (Throwable) {
                $settings = null;
            }
        }

        $mode = $settings?->theme_season ?? self::MODE_AUTO;

        if (in_array($mode, self::SEASONS, true)) {
            return $mode;
        }

        return self::forDate($at);
    }

    /**
     * Determine the Northern Hemisphere astronomical season for a given instant
     * using UK local time (Europe/London).
     */
    public static function forDate(?CarbonInterface $at = null): string
    {
        $moment = $at
            ? CarbonImmutable::instance($at)->setTimezone(self::TIMEZONE)
            : CarbonImmutable::now(self::TIMEZONE);

        $boundaries = self::boundariesForYear($moment->year);

        if ($moment->lt($boundaries[self::SPRING])) {
            return self::WINTER;
        }

        if ($moment->lt($boundaries[self::SUMMER])) {
            return self::SPRING;
        }

        if ($moment->lt($boundaries[self::AUTUMN])) {
            return self::SUMMER;
        }

        if ($moment->lt($boundaries[self::WINTER])) {
            return self::AUTUMN;
        }

        return self::WINTER;
    }

    /**
     * Return the next upcoming astronomical season transition after the given moment.
     *
     * @return array{season: string, at: CarbonImmutable}
     */
    public static function nextTransition(?CarbonInterface $at = null): array
    {
        $moment = $at
            ? CarbonImmutable::instance($at)->setTimezone(self::TIMEZONE)
            : CarbonImmutable::now(self::TIMEZONE);

        foreach ([$moment->year, $moment->year + 1] as $year) {
            foreach (self::boundariesForYear($year) as $season => $boundary) {
                if ($boundary->gt($moment)) {
                    return [
                        'season' => $season,
                        'at' => $boundary,
                    ];
                }
            }
        }

        $next = self::boundariesForYear($moment->year + 1)[self::SPRING];

        return ['season' => self::SPRING, 'at' => $next];
    }

    /**
     * Compute exact astronomical equinox and solstice instants for a given year
     * in Europe/London using Jean Meeus, Astronomical Algorithms (Table 27.B).
     *
     * @return array{spring: CarbonImmutable, summer: CarbonImmutable, autumn: CarbonImmutable, winter: CarbonImmutable}
     */
    public static function boundariesForYear(int $year): array
    {
        return [
            self::SPRING => self::julianEphemerisToLondon(self::seasonJde($year, 0)),
            self::SUMMER => self::julianEphemerisToLondon(self::seasonJde($year, 1)),
            self::AUTUMN => self::julianEphemerisToLondon(self::seasonJde($year, 2)),
            self::WINTER => self::julianEphemerisToLondon(self::seasonJde($year, 3)),
        ];
    }

    /**
     * Display metadata and key swatch hex codes for each seasonal palette.
     *
     * @return array<string, array{
     *     label: string,
     *     palette: string,
     *     description: string,
     *     theme_color: string,
     *     swatches: array{50: string, 100: string, 500: string, 700: string, 900: string, 950: string}
     * }>
     */
    public static function palettes(): array
    {
        return [
            self::SPRING => [
                'label' => 'Spring',
                'palette' => 'Heritage Club Green',
                'description' => 'Classic tournament-baize green — the club’s signature palette.',
                'theme_color' => '#1d3129',
                'swatches' => [
                    50 => '#f2f7f4',
                    100 => '#dfeae3',
                    500 => '#477a64',
                    700 => '#2b4d41',
                    900 => '#1d3129',
                    950 => '#101c17',
                ],
            ],
            self::SUMMER => [
                'label' => 'Summer',
                'palette' => 'Coastal Teal & Slate Blue',
                'description' => 'Crisp maritime teal-blue that feels fresh in summer.',
                'theme_color' => '#1a3544',
                'swatches' => [
                    50 => '#f0f7f9',
                    100 => '#daecf1',
                    500 => '#337b96',
                    700 => '#245066',
                    900 => '#1a3544',
                    950 => '#0f202a',
                ],
            ],
            self::AUTUMN => [
                'label' => 'Autumn',
                'palette' => 'Mahogany & Warm Claret',
                'description' => 'Rich rosewood claret inspired by autumn foliage and Staunton sets.',
                'theme_color' => '#46221c',
                'swatches' => [
                    50 => '#faf4f2',
                    100 => '#f3e4e0',
                    500 => '#9b5242',
                    700 => '#6a3228',
                    900 => '#46221c',
                    950 => '#28120e',
                ],
            ],
            self::WINTER => [
                'label' => 'Winter',
                'palette' => 'Midnight Indigo & Frost Slate',
                'description' => 'Deep twilight navy-slate evoking crisp winter club nights.',
                'theme_color' => '#212c46',
                'swatches' => [
                    50 => '#f3f5fa',
                    100 => '#e4e9f4',
                    500 => '#4f6aa0',
                    700 => '#31436c',
                    900 => '#212c46',
                    950 => '#12192a',
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     label: string,
     *     palette: string,
     *     description: string,
     *     theme_color: string,
     *     swatches: array{50: string, 100: string, 500: string, 700: string, 900: string, 950: string}
     * }
     */
    public static function metadata(string $season): array
    {
        $palettes = self::palettes();

        return $palettes[$season] ?? $palettes[self::SPRING];
    }

    /**
     * Julian Ephemeris Day (JDE) for March equinox (0), June solstice (1),
     * September equinox (2), or December solstice (3) — Meeus Table 27.B.
     */
    protected static function seasonJde(int $year, int $index): float
    {
        $y = ($year - 2000) / 1000.0;
        $y2 = $y * $y;
        $y3 = $y2 * $y;
        $y4 = $y3 * $y;

        $jde0 = match ($index) {
            0 => 2451623.80984 + 365242.37404 * $y + 0.05169 * $y2 - 0.00411 * $y3 - 0.00057 * $y4,
            1 => 2451716.56767 + 365241.62603 * $y + 0.00325 * $y2 + 0.00888 * $y3 - 0.00030 * $y4,
            2 => 2451810.21715 + 365242.01767 * $y - 0.11575 * $y2 + 0.00337 * $y3 + 0.00078 * $y4,
            default => 2451900.05952 + 365242.74049 * $y - 0.06223 * $y2 - 0.00823 * $y3 + 0.00032 * $y4,
        };

        $t = ($jde0 - 2451545.0) / 36525.0;
        $w = 35999.373 * $t - 2.47;
        $deltaLambda = 1.0 + 0.0334 * cos(deg2rad($w)) + 0.0007 * cos(deg2rad(2.0 * $w));

        $periodicTerms = [
            [485, 324.96, 1934.136],
            [203, 337.23, 32964.467],
            [199, 342.08, 20.186],
            [182, 27.85, 445267.112],
            [156, 73.14, 45036.886],
            [136, 171.52, 22518.443],
            [77, 222.54, 65928.934],
            [74, 296.72, 3034.906],
            [70, 243.58, 9037.513],
            [58, 119.81, 33718.147],
            [52, 297.17, 150.678],
            [50, 21.02, 2281.226],
            [45, 247.54, 29929.562],
            [44, 325.15, 31555.956],
            [29, 60.93, 4443.417],
            [18, 155.12, 67555.328],
            [17, 288.79, 4562.452],
            [16, 198.04, 62894.029],
            [14, 199.76, 31436.921],
            [12, 95.39, 14577.848],
            [12, 287.11, 31931.756],
            [12, 320.81, 34777.259],
            [9, 227.73, 1222.114],
            [8, 15.45, 16859.074],
        ];

        $s = 0.0;
        foreach ($periodicTerms as [$a, $b, $c]) {
            $s += $a * cos(deg2rad($b + $c * $t));
        }

        return $jde0 + (0.00001 * $s) / $deltaLambda;
    }

    /**
     * Convert Julian Ephemeris Day (TT) to a UTC Unix timestamp (applying ~69.2s
     * Delta-T for the 2020s+) and express it in Europe/London.
     */
    protected static function julianEphemerisToLondon(float $jde): CarbonImmutable
    {
        $unixSeconds = (int) round(($jde - 2440587.5) * 86400.0 - 69.2);

        return CarbonImmutable::createFromTimestampUTC($unixSeconds)
            ->setTimezone(self::TIMEZONE);
    }
}
