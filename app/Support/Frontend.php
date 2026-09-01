<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Center\Models\Center;
use Modules\Center\Models\State;
use Modules\Course\Models\Course;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;

/**
 * Helpers for the public website (routes/web.php "Frontend Routes", views under
 * resources/views/frontend). View-facing formatting lives here rather than on
 * the models so the admin backend and the portals stay untouched.
 */
final class Frontend
{
    public const STATS_CACHE_KEY = 'frontend.stats';

    /** Seconds the headline counters are cached for — social proof, not reporting. */
    public const STATS_TTL = 600;

    /**
     * Headline numbers for the hero / about page counters.
     *
     * @return array{courses: int, centers: int, trainers: int, students: int}
     */
    public static function stats(): array
    {
        return Cache::remember(self::STATS_CACHE_KEY, self::STATS_TTL, fn () => [
            'courses' => Course::active()->count(),
            'centers' => Center::query()->where('status', 1)->count(),
            'trainers' => Trainer::query()->where('status', 1)->count(),
            'students' => Student::query()->where('status', 1)->count(),
        ]);
    }

    public static function flushStats(): void
    {
        Cache::forget(self::STATS_CACHE_KEY);
    }

    /**
     * Where each Indian state sits on the jVectorMap "in_mill" map behind the
     * Centre Locator (public/assets/js/jquery-jvectormap-in-mill.js): the map's
     * region code plus a marker position (lat, lng), keyed by states.state_code
     * — the RTO-style codes the StateSeeder uses, with the ISO spellings as
     * aliases. The map predates the 2014 split, so Telangana shares Andhra
     * Pradesh's region while keeping its own marker.
     *
     * @var array<string, array{string, float, float}>
     */
    public const INDIA_MAP = [
        'AN' => ['IN-AN', 11.70, 92.70],
        'AP' => ['IN-AP', 15.90, 79.70],
        'AR' => ['IN-AR', 28.20, 94.70],
        'AS' => ['IN-AS', 26.20, 92.90],
        'BR' => ['IN-BR', 25.10, 85.30],
        'CH' => ['IN-CH', 30.73, 76.78],
        'CG' => ['IN-CT', 21.30, 81.90],
        'CT' => ['IN-CT', 21.30, 81.90],
        'DD' => ['IN-DD', 20.40, 72.85],
        'DL' => ['IN-DL', 28.65, 77.20],
        'DN' => ['IN-DN', 20.27, 73.00],
        'GA' => ['IN-GA', 15.30, 74.00],
        'GJ' => ['IN-GJ', 22.30, 71.20],
        'HP' => ['IN-HP', 31.90, 77.20],
        'HR' => ['IN-HR', 29.10, 76.10],
        'JH' => ['IN-JH', 23.60, 85.30],
        'JK' => ['IN-JK', 33.80, 75.30],
        'KA' => ['IN-KA', 15.00, 75.80],
        'KL' => ['IN-KL', 10.50, 76.30],
        'MH' => ['IN-MH', 19.60, 75.60],
        'ML' => ['IN-ML', 25.50, 91.30],
        'MN' => ['IN-MN', 24.70, 93.90],
        'MP' => ['IN-MP', 23.50, 78.50],
        'MZ' => ['IN-MZ', 23.30, 92.80],
        'NL' => ['IN-NL', 26.10, 94.50],
        'OD' => ['IN-OR', 20.50, 84.50],
        'OR' => ['IN-OR', 20.50, 84.50],
        'PB' => ['IN-PB', 31.00, 75.40],
        'PY' => ['IN-PY', 11.93, 79.80],
        'RJ' => ['IN-RJ', 26.90, 73.80],
        'SK' => ['IN-SK', 27.50, 88.50],
        'TN' => ['IN-TN', 11.00, 78.40],
        'TR' => ['IN-TR', 23.80, 91.70],
        'TS' => ['IN-AP', 17.90, 79.30],
        'TG' => ['IN-AP', 17.90, 79.30],
        'UP' => ['IN-UP', 26.90, 80.90],
        'UK' => ['IN-UT', 30.10, 79.20],
        'UT' => ['IN-UT', 30.10, 79.20],
        'WB' => ['IN-WB', 23.50, 87.50],
    ];

    /**
     * state_code by lower-cased state name, for rows saved without a code
     * (including the older spellings the map itself uses).
     *
     * @var array<string, string>
     */
    private const INDIA_STATE_NAMES = [
        'andaman and nicobar' => 'AN', 'andaman and nicobar islands' => 'AN',
        'andhra pradesh' => 'AP', 'arunachal pradesh' => 'AR', 'assam' => 'AS', 'bihar' => 'BR',
        'chandigarh' => 'CH', 'chhattisgarh' => 'CG', 'daman and diu' => 'DD',
        'delhi' => 'DL', 'new delhi' => 'DL', 'nct of delhi' => 'DL', 'delhi / ncr' => 'DL', 'delhi ncr' => 'DL',
        'dadra and nagar haveli' => 'DN', 'goa' => 'GA', 'gujarat' => 'GJ', 'himachal pradesh' => 'HP',
        'haryana' => 'HR', 'jharkhand' => 'JH', 'jammu and kashmir' => 'JK', 'karnataka' => 'KA',
        'kerala' => 'KL', 'maharashtra' => 'MH', 'meghalaya' => 'ML', 'manipur' => 'MN',
        'madhya pradesh' => 'MP', 'mizoram' => 'MZ', 'nagaland' => 'NL', 'odisha' => 'OD', 'orissa' => 'OD',
        'punjab' => 'PB', 'puducherry' => 'PY', 'pondicherry' => 'PY', 'rajasthan' => 'RJ', 'sikkim' => 'SK',
        'tamil nadu' => 'TN', 'tripura' => 'TR', 'telangana' => 'TS', 'uttar pradesh' => 'UP',
        'uttarakhand' => 'UK', 'uttaranchal' => 'UK', 'west bengal' => 'WB',
    ];

    /**
     * The map region and marker position for a state, or null when it is not
     * on the India map (Bangladesh, or an unknown state).
     *
     * @return array{code: string, latLng: array{float, float}}|null
     */
    public static function mapRegion(?State $state): ?array
    {
        if (! $state) {
            return null;
        }

        $code = Str::upper(trim((string) $state->state_code));

        if (! isset(self::INDIA_MAP[$code])) {
            $code = self::INDIA_STATE_NAMES[Str::lower(trim((string) $state->name))] ?? '';
        }

        $entry = self::INDIA_MAP[$code] ?? null;

        return $entry ? ['code' => $entry[0], 'latLng' => [$entry[1], $entry[2]]] : null;
    }

    /**
     * Absolute URL of a section of the single-page site — "/#courses",
     * "/?course=slug#contact" — for redirects and links from other pages.
     *
     * @param  array<string, string>  $query
     */
    public static function anchor(string $section, array $query = []): string
    {
        return rtrim(url('/'), '/').'/'.($query ? '?'.Arr::query($query) : '').'#'.$section;
    }

    /**
     * Link to a section: a bare fragment while on the single page itself (the
     * browser only scrolls), the absolute URL from any other page.
     */
    public static function link(string $section): string
    {
        return request()->routeIs('frontend.index') ? '#'.$section : self::anchor($section);
    }

    /**
     * "₹12,000 – ₹15,000", "₹12,000", or a "contact us" label when no fee is set.
     */
    public static function feeLabel(Course $course): string
    {
        $min = (float) ($course->fee_min ?? 0);
        $max = (float) ($course->fee_max ?? 0);

        if ($min <= 0 && $max <= 0) {
            return __('Contact for fees');
        }

        if ($min > 0 && $max > 0 && $min !== $max) {
            return self::money(min($min, $max)).' – '.self::money(max($min, $max));
        }

        return self::money($min > 0 ? $min : $max);
    }

    /** Indian-rupee amount, dropping the decimals when they are zero. */
    public static function money(float $amount): string
    {
        return '₹'.number_format($amount, fmod($amount, 1.0) > 0 ? 2 : 0);
    }

    /**
     * Human labels for the languages a course is offered in (default language
     * first, then any additional supported languages).
     *
     * @return list<string>
     */
    public static function languages(Course $course): array
    {
        return collect([$course->language_default])
            ->merge($course->languages_supported ?: [])
            ->filter()
            ->unique()
            ->map(fn (string $code) => Student::LANGUAGES[$code] ?? Str::upper($code))
            ->values()
            ->all();
    }

    /**
     * Admin-authored rich text (the course editor's HTML) reduced to a safe
     * subset for a public page. Plain text is wrapped into paragraphs.
     */
    public static function richText(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $allowed = '<p><br><ul><ol><li><strong><b><em><i><u><s><h2><h3><h4><h5><a><blockquote>'
            .'<span><div><table><thead><tbody><tr><td><th><img><hr>';

        $clean = strip_tags($html, $allowed);

        // Drop inline event handlers and javascript: URLs that strip_tags keeps.
        $clean = (string) preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = (string) preg_replace('/(href|src)\s*=\s*(["\']?)\s*javascript:[^"\'>\s]*/i', '$1=$2#', $clean);

        if (! Str::contains($clean, '<')) {
            return nl2br(e($clean));
        }

        return $clean;
    }
}
