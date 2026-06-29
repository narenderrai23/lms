<?php

namespace Modules\Assessment\Support;

use Modules\Settings\Models\Setting;

/**
 * Typed accessor for configurable quiz settings stored in the settings table.
 */
class AssessmentSettings
{
    public const ASSIGNMENT_ROUND_ROBIN = 'round_robin';

    public const DEFAULTS = [
        'quiz_duration_minutes' => 10,
        'passing_percentage' => 70,
        'assignment_method' => self::ASSIGNMENT_ROUND_ROBIN,
        'auto_submit' => 1,
    ];

    public static function get(string $key): mixed
    {
        return Setting::get($key, self::DEFAULTS[$key] ?? null);
    }

    public static function durationMinutes(): int
    {
        return (int) self::get('quiz_duration_minutes');
    }


    public static function passingPercentage(): float
    {
        return (float) self::get('passing_percentage');
    }

    public static function assignmentMethod(): string
    {
        return (string) self::get('assignment_method');
    }

    public static function autoSubmit(): bool
    {
        return (bool) self::get('auto_submit');
    }
}
