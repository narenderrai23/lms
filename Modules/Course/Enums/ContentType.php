<?php

namespace Modules\Course\Enums;

/**
 * The kinds of content a course module can hold.
 *
 * Single source of truth for the content `type` value (stored in
 * course_contents.type), its display icon and its accent colour — replacing the
 * $contentIcons / $contentColors arrays that were previously copy-pasted across
 * the admin and student-portal views.
 *
 * Usage:
 *   ContentType::Pdf->icon()            // 'ti ti-file-text'
 *   ContentType::iconFor($content->type) // safe lookup from a raw string
 *   ContentType::values()               // ['video','reel',…] for validation
 */
enum ContentType: string
{
    case Video = 'video';
    case Reel = 'reel';
    case Audio = 'audio';
    case Pdf = 'pdf';
    case Mindmap = 'mindmap';
    case Notes = 'notes';

    /** Fallbacks used when a raw type value doesn't map to a known case. */
    public const FALLBACK_ICON = 'ti ti-file';
    public const FALLBACK_COLOR = '#64748b';

    /** Full Tabler icon class (base `ti` + glyph). */
    public function icon(): string
    {
        return match ($this) {
            self::Video   => 'ti ti-player-play',
            self::Reel    => 'ti ti-movie',
            self::Audio   => 'ti ti-volume',
            self::Pdf     => 'ti ti-file-text',
            self::Mindmap => 'ti ti-sitemap',
            self::Notes   => 'ti ti-file-text',
        };
    }

    /** Accent colour (hex) for the content-row icon chip. */
    public function color(): string
    {
        return match ($this) {
            self::Video   => '#6366f1',
            self::Reel    => '#ec4899',
            self::Audio   => '#f59e0b',
            self::Pdf     => '#ef4444',
            self::Mindmap => '#10b981',
            self::Notes   => '#0ea5e9',
        };
    }

    /** Translated label (course::text.type_video, …). */
    public function label(): string
    {
        return __('course::text.type_'.$this->value);
    }

    /** All type values — handy for validation rules, e.g. Rule::in(ContentType::values()). */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * value => icon map. Drop-in replacement for the old $contentIcons array.
     *
     * @return array<string, string>
     */
    public static function icons(): array
    {
        return array_column(
            array_map(fn (self $c) => [$c->value, $c->icon()], self::cases()),
            1,
            0
        );
    }

    /**
     * value => colour map. Drop-in replacement for the old $contentColors array.
     *
     * @return array<string, string>
     */
    public static function colors(): array
    {
        return array_column(
            array_map(fn (self $c) => [$c->value, $c->color()], self::cases()),
            1,
            0
        );
    }

    /** Icon for a raw type string, falling back to a generic file icon. */
    public static function iconFor(?string $type): string
    {
        return self::tryFrom((string) $type)?->icon() ?? self::FALLBACK_ICON;
    }

    /** Accent colour for a raw type string, falling back to a neutral grey. */
    public static function colorFor(?string $type): string
    {
        return self::tryFrom((string) $type)?->color() ?? self::FALLBACK_COLOR;
    }
}
