<?php

namespace Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Student\Models\Student;

/**
 * One student's biometric attendance for one day. check_in/check_out come from
 * the first/last punch of the day; worked_minutes decides the status against
 * the thresholds in config/attendance.php. Every row is computed from the
 * punches — there is no manual admin override.
 *
 * This is daily center presence — unrelated to Modules\Course\Models\ClassAttendance,
 * which records per-session attendance marked by a trainer.
 */
class StudentAttendance extends Model
{
    use SoftDeletes;

    public const STATUS_ABSENT = 0;

    public const STATUS_PRESENT = 1;

    public const STATUS_HALF_DAY = 2;

    protected $table = 'student_attendances';

    protected $fillable = [
        'student_id',
        'date',
        'check_in',
        'check_out',
        'worked_minutes',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'date'           => 'date',
            'check_in'       => 'datetime',
            'check_out'      => 'datetime',
            'worked_minutes' => 'integer',
            'status'         => 'integer',
        ];
    }

    /**
     * Saved as a bare Y-m-d, never with a time part. The date cast alone writes
     * "2026-09-17 00:00:00": MySQL's DATE column drops the time, but SQLite
     * keeps the string, and whereBetween('date', [from, to]) then misses the
     * last day of the range ("2026-09-17 00:00:00" sorts after "2026-09-17").
     * Reading still goes through the date cast.
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => $value === null ? null : $this->asDateTime($value)->toDateString(),
        );
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** The raw machine punches behind this day (not a FK relation — matched by student + day). */
    public function punches()
    {
        return AttendancePunch::where('student_id', $this->student_id)
            ->whereBetween('punched_at', [
                $this->date->copy()->startOfDay(),
                $this->date->copy()->endOfDay(),
            ])
            ->orderBy('punched_at');
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_PRESENT  => 'Present',
            self::STATUS_HALF_DAY => 'Half Day',
            self::STATUS_ABSENT   => 'Absent',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ((int) ($this->attributes['status'] ?? -1)) {
            self::STATUS_PRESENT  => '<span class="badge bg-success">'.__('Present').'</span>',
            self::STATUS_HALF_DAY => '<span class="badge bg-warning text-dark">'.__('Half Day').'</span>',
            self::STATUS_ABSENT   => '<span class="badge bg-danger">'.__('Absent').'</span>',
            default               => '<span class="badge bg-secondary">'.__('Unknown').'</span>',
        };
    }

    /** "8h 25m" for the tables. */
    public function getWorkedLabelAttribute(): string
    {
        if ($this->worked_minutes <= 0) {
            return '—';
        }

        return intdiv($this->worked_minutes, 60).'h '.($this->worked_minutes % 60).'m';
    }
}
