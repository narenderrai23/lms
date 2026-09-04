<?php

namespace Modules\Student\Models;

use App\Models\Traits\HasTableColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;

class Student extends Authenticatable
{
    use HasFactory, HasTableColumns, Notifiable, SoftDeletes;

    protected $guard = 'student';

    // protected $table = 'students';

    /**
     * Supported regional / preferred languages (code => label).
     * Stored as the code on the student; label is shown in the UI.
     */
    public const LANGUAGES = [
        'en' => 'English',
        'hi' => 'Hindi',
        'bn' => 'Bengali',
        'mr' => 'Marathi',
        'te' => 'Telugu',
        'ta' => 'Tamil',
        'gu' => 'Gujarati',
        'kn' => 'Kannada',
        'ml' => 'Malayalam',
        'pa' => 'Punjabi',
        'or' => 'Odia',
        'ur' => 'Urdu',
        'as' => 'Assamese',
    ];

    /**
     * Personal / education / contact details a student is expected to complete
     * after signing up. The dashboard shows a "complete your profile" prompt
     * while any of these is still blank. Keys are grouped by where the value
     * lives: 'self' = a column on the students table, 'profile' = the 1:1
     * student_profiles row (see {@see profile()}).
     *
     * @var array<string, array<int, string>>
     */
    public const REQUIRED_DETAIL_FIELDS = [
        'self' => [
            'mobile', 'gender', 'date_of_birth', 'address', 'preferred_language',
            'school_qualification', 'school_board', 'school_year_of_passing',
            'qualification', 'institution',
        ],
        'profile' => [
            'alternate_mobile', 'personal_email', 'blood_group', 'permanent_address',
        ],
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile',
        'preferred_language',
        'gender',
        'date_of_birth',
        'address',
        'school_qualification',
        'school_board',
        'school_year_of_passing',
        'school_grade',
        'qualification',
        'specialization',
        'institution',
        'board_university',
        'year_of_passing',
        'grade',
        'avatar',
        'status',
        'enrollment_number',
        'biometric_id',
        'center_id',
        'last_login',
        'last_ip',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'date_of_birth'         => 'date',
            'school_year_of_passing' => 'integer',
            'year_of_passing'       => 'integer',
            'last_login'        => 'datetime',
            'deleted_at'        => 'datetime',
            'status'            => 'integer',
        ];
    }

    /**
     * Status label as an HTML badge (for datatables / show pages).
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((int) ($this->attributes['status'] ?? -1)) {
            0       => '<span class="badge bg-danger">Inactive</span>',
            1       => '<span class="badge bg-success">Active</span>',
            2       => '<span class="badge bg-warning text-dark">Pending</span>',
            default => '<span class="badge bg-secondary">Unknown</span>',
        };
    }

    protected static function newFactory()
    {
        return \Modules\Student\database\factories\StudentFactory::new();
    }

    /**
     * Auto-assign an enrollment number on create when one wasn't supplied.
     * The number is server-generated and read-only in the admin form.
     */
    protected static function booted(): void
    {
        static::creating(function (self $student): void {
            if (empty($student->enrollment_number)) {
                $student->enrollment_number = static::nextEnrollmentNumber();
            }
        });
    }

    /**
     * Next sequential enrollment number in the STU###### series.
     *
     * Reads the current maximum, increments it, and skips any value that is
     * already taken (e.g. after manual inserts) so the unique constraint holds.
     */
    public static function nextEnrollmentNumber(string $prefix = 'STU', int $start = 100001): string
    {
        $max = static::withTrashed()
            ->where('enrollment_number', 'like', $prefix.'%')
            ->max('enrollment_number');

        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : $start;

        do {
            $candidate = $prefix.$next;
            $next++;
        } while (static::withTrashed()->where('enrollment_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Course enrollments for this student.
     *
     * The course_enrollments table is the source of truth for which courses a
     * student is taking (see {@see courses()} for the relational view).
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /**
     * Active (non-expired, status = 1) enrollments only.
     */
    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->active();
    }

    /**
     * The center this student belongs to.
     */
    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }

    /**
     * Courses this student is enrolled in (many-to-many through course_enrollments).
     *
     * This is the relational view of {@see enrollments()}; use enrollments() when
     * you need the pivot row's progress data (module completions, content views).
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_enrollments')
            ->withPivot(['status', 'started_at', 'expires_at'])
            ->withTimestamps();
    }

    /**
     * Batches (cohorts) this student is part of, via their enrollments.
     * Through the batch a student reaches its trainer and offering center.
     */
    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(\Modules\Course\Models\Batch::class, 'course_enrollments')
            ->distinct();
    }

    /**
     * 1:1 supplementary identity / communication / medical details.
     */
    public function profile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * Required-detail field keys that are still blank for this student.
     *
     * An empty array means every expected detail is filled in. The dashboard
     * uses this both to decide whether to show the completion prompt and to
     * render only the fields that actually need filling. Profile-side keys are
     * read through the 1:1 profile relation (missing row → all blank).
     *
     * @return array<int, string>
     */
    public function missingRequiredDetails(): array
    {
        $this->loadMissing('profile');

        $missing = [];

        foreach (self::REQUIRED_DETAIL_FIELDS['self'] as $field) {
            if (blank($this->{$field})) {
                $missing[] = $field;
            }
        }

        foreach (self::REQUIRED_DETAIL_FIELDS['profile'] as $field) {
            if (blank($this->profile?->{$field})) {
                $missing[] = $field;
            }
        }

        return $missing;
    }

    /**
     * Whether the student has filled in every required profile detail.
     */
    public function hasCompletedRequiredDetails(): bool
    {
        return $this->missingRequiredDetails() === [];
    }

    /**
     * Uploaded documents (marksheets, certificates, ID proof, photo, …).
     */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }
}
