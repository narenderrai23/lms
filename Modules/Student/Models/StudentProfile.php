<?php

namespace Modules\Student\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    protected $fillable = [
        'student_id',
        'aadhaar_number',
        'pan_number',
        'alternate_mobile',
        'personal_email',
        'permanent_address',
        'correspondence_address',
        'blood_group',
        'allergies',
        'medical_notes',
    ];

    /**
     * Fields the admin form edits — used by the controller to pull just the
     * profile attributes out of the validated request payload.
     *
     * @return array<int, string>
     */
    public static function editableFields(): array
    {
        return [
            'aadhaar_number',
            'pan_number',
            'alternate_mobile',
            'personal_email',
            'permanent_address',
            'correspondence_address',
            'blood_group',
            'allergies',
            'medical_notes',
        ];
    }

    /**
     * Aadhaar shown masked (only the last 4 digits) — never render the raw value.
     */
    public function getMaskedAadhaarAttribute(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->aadhaar_number);

        if (strlen($digits) < 4) {
            return $this->aadhaar_number ?: null;
        }

        return 'XXXX-XXXX-'.substr($digits, -4);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
