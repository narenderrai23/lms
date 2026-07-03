<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Student\Models\Student;

/**
 * A course-completion certificate issued to a student. Eligibility is enforced
 * by the issuing controller (all modules complete + final exam passed); this is
 * the persisted register + the printable record.
 */
class Certificate extends Model
{
    use SoftDeletes;

    // protected $table = 'certificates';

    protected $fillable = [
        'student_id',
        'course_id',
        'batch_id',
        'certificate_no',
        'issued_by',
        'issued_by_name',
        'issued_at',
        'final_percentage',
        'remarks',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'issued_at'        => 'datetime',
            'final_percentage' => 'decimal:2',
            'status'           => 'integer',
            'deleted_at'       => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function isRevoked(): bool
    {
        return (int) $this->status === 0;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ((int) ($this->attributes['status'] ?? -1)) {
            1       => '<span class="badge bg-success">Issued</span>',
            0       => '<span class="badge bg-danger">Revoked</span>',
            default => '<span class="badge bg-secondary">Unknown</span>',
        };
    }

    /**
     * Generate the next certificate number in the CERT-YYYY-###### series.
     * Skips any already-taken value so the unique constraint always holds.
     */
    public static function nextNumber(string $prefix = 'CERT'): string
    {
        $year = now()->year;
        $stem = $prefix.'-'.$year.'-';

        $max = static::withTrashed()
            ->where('certificate_no', 'like', $stem.'%')
            ->max('certificate_no');

        $next = $max ? ((int) substr($max, strlen($stem))) + 1 : 1;

        do {
            $candidate = $stem.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            $next++;
        } while (static::withTrashed()->where('certificate_no', $candidate)->exists());

        return $candidate;
    }
}
