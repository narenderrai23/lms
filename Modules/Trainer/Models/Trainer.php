<?php

namespace Modules\Trainer\Models;

use App\Models\Traits\HasTableColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Modules\Center\Models\Center;
use Modules\Course\Models\Batch;
use Modules\Course\Models\Course;
use Modules\Student\Models\Student;

class Trainer extends Authenticatable
{
    use HasFactory, HasRoles, HasTableColumns, Notifiable, SoftDeletes;

    protected $guard = 'trainer';

    /** Spatie resolves roles/permissions on the `trainer` guard. */
    protected string $guard_name = 'trainer';

    // protected $table = 'trainers';

    /** The centers this trainer belongs to. */
    public function centers(): BelongsToMany
    {
        return $this->belongsToMany(Center::class, 'center_trainer')->withTimestamps();
    }

    /** Batches (cohorts) this trainer teaches. */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /** Courses this trainer teaches, derived from their batches (distinct). */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'batches')->distinct();
    }

    /**
     * Enrollments in this trainer's batches (Trainer -> batches -> enrollments).
     */
    public function enrollments(): HasManyThrough
    {
        return $this->hasManyThrough(
            \Modules\Course\Models\CourseEnrollment::class,
            Batch::class,
            'trainer_id', // FK on batches -> trainers
            'batch_id',   // FK on course_enrollments -> batches
            'id',         // local key on trainers
            'id'          // local key on batches
        );
    }

    /**
     * Students this trainer teaches, across all their batches.
     *
     * Returns a query builder (not an Eloquent relation) because a student
     * reaches a batch through two hops — enrollments then batch. Use
     * {@see $trainer->students()->get()}.
     */
    public function students(): \Illuminate\Database\Eloquent\Builder
    {
        return Student::whereHas('enrollments.batch', function ($q) {
            $q->where('trainer_id', $this->getKey());
        });
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile',
        'gender',
        'date_of_birth',
        'address',
        'avatar',
        'status',
        'specialization',
        'qualification',
        'experience_years',
        'bio',
        'last_login',
        'last_ip',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'date_of_birth'     => 'date',
            'last_login'        => 'datetime',
            'deleted_at'        => 'datetime',
            'status'            => 'integer',
            'experience_years'  => 'integer',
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
        return \Modules\Trainer\database\factories\TrainerFactory::new();
    }
}
