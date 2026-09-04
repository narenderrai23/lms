<?php

namespace Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Models\Student;

/**
 * One raw check-in/out event from the biometric machine, kept for audit.
 * Every stored punch belongs to a known student — a punch whose biometric id
 * doesn't match any student is skipped before it ever reaches this table.
 */
class AttendancePunch extends Model
{
    protected $table = 'student_attendance_punches';

    protected $fillable = [
        'biometric_id',
        'student_id',
        'device_id',
        'direction',
        'punched_at',
    ];

    protected function casts(): array
    {
        return [
            'punched_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
