<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Models\Student;

/**
 * One student's attendance mark for a class session.
 */
class ClassAttendance extends Model
{
    // protected $table = 'class_attendances';

    protected $fillable = [
        'class_session_id',
        'student_id',
        'status',
        'remarks',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public static function statuses(): array
    {
        return [1 => 'Present', 0 => 'Absent', 2 => 'Late'];
    }
}
