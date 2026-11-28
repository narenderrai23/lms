<?php

namespace Modules\Language\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
use Modules\Language\database\factories\LanguageFactory;

/**
 * A language the platform supports.
 *
 * Single source of truth for:
 *   • the student "preferred language" dropdown (active languages), and
 *   • the assessment auto-translation source + target locales.
 *
 * Extends {@see BaseModel} so it inherits created_by/updated_by stamping, soft
 * deletes, the `status` (1 = active) convention and the `active()` scope.
 */
class Language extends BaseModel
{
    use HasFactory;

    protected $table = 'languages';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'is_translation_target' => 'boolean',
            'is_source' => 'boolean',
            'sort_order' => 'integer',
            'status' => 'integer',
        ]);
    }

    /** Bust the cached lookups whenever a language is saved/deleted/restored. */
    protected static function booted(): void
    {
        $flush = static fn () => Cache::forget('languages.lookup');

        static::saved($flush);
        static::deleted($flush);
        static::restored($flush);
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return LanguageFactory::new();
    }

    // ── Source-of-truth helpers ──────────────────────────────────────────
    // Cached as one small array so repeated lookups (dropdowns, validation,
    // the translation-config override) don't re-query on every call.

    /**
     * @return array{names: array<string,string>, active: array<string,string>, source: ?string, targets: array<int,string>}
     */
    protected static function lookup(): array
    {
        return Cache::rememberForever('languages.lookup', function () {
            $all = static::orderBy('sort_order')->orderBy('name')->get();

            $source = $all->firstWhere('is_source', true)?->code;

            return [
                'names' => $all->pluck('name', 'code')->all(),
                'active' => $all->where('status', 1)->pluck('name', 'code')->all(),
                'source' => $source,
                'targets' => $all->where('status', 1)
                    ->where('is_translation_target', true)
                    ->pluck('code')
                    ->reject(fn ($code) => $code === $source)
                    ->values()
                    ->all(),
            ];
        });
    }

    /**
     * Active languages as code => name, for selection dropdowns.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return static::lookup()['active'];
    }

    /**
     * Every language as code => name, for rendering labels regardless of status.
     *
     * @return array<string, string>
     */
    public static function names(): array
    {
        return static::lookup()['names'];
    }

    /** Display name for a locale code, or null when unknown. */
    public static function nameFor(?string $code): ?string
    {
        return $code ? (static::lookup()['names'][$code] ?? null) : null;
    }

    /** The source language code (questions are authored in), or null. */
    public static function sourceCode(): ?string
    {
        return static::lookup()['source'];
    }

    /**
     * Active target locales to auto-translate into (excludes the source).
     *
     * @return array<int, string>
     */
    public static function targetCodes(): array
    {
        return static::lookup()['targets'];
    }
}
