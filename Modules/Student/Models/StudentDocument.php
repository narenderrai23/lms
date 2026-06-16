<?php

namespace Modules\Student\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class StudentDocument extends Model
{
    protected $fillable = [
        'student_id',
        'type',
        'file_path',
        'original_name',
    ];

    /**
     * Known document types → human label. "other" is repeatable (a student may
     * upload any number); the rest are single-slot (a new upload replaces the
     * previous file of that type). Add a type here, no migration needed.
     */
    public const TYPES = [
        'aadhaar_pan'           => 'Aadhaar / PAN',
        'tenth_marksheet'       => '10th Marksheet',
        'twelfth_marksheet'     => '12th Marksheet',
        'graduation_certificate' => 'Graduation Certificate',
        'id_proof'              => 'ID Proof',
        'photo'                 => 'Passport Size Photo',
        'other'                 => 'Other Certificate',
    ];

    /**
     * Single-slot types: a fresh upload replaces the existing file. "other" is
     * excluded because it is repeatable.
     *
     * @return array<int, string>
     */
    public static function singleSlotTypes(): array
    {
        return array_values(array_diff(array_keys(self::TYPES), ['other']));
    }

    public function label(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }

    /**
     * Public URL for the stored file (paths are saved as "storage/...").
     */
    public function getUrlAttribute(): string
    {
        return asset($this->file_path);
    }

    /**
     * Remove the underlying file from the public disk when the row is deleted.
     */
    protected static function booted(): void
    {
        static::deleting(function (self $document): void {
            if ($document->file_path && str_starts_with($document->file_path, 'storage/')) {
                Storage::disk('public')->delete(substr($document->file_path, strlen('storage/')));
            }
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
