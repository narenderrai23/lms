<?php

namespace Modules\Center\Models;

use App\Models\BaseModel;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

/**
 * A Center is also the authenticatable login for its staff (the former
 * CenterUser was merged in): it uses the `center` guard and the
 * center_password_reset_tokens broker.
 */
class Center extends BaseModel implements AuthenticatableContract, CanResetPasswordContract
{
    use AuthenticatableTrait;
    use CanResetPasswordTrait;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    // protected $table = 'centers';

    protected $fillable = [
        'code',
        'name',
        'mobile',
        'mobile_alt',
        'email',
        'password',
        'role',
        'avatar',
        'address',
        'google_link',
        'city',
        'gst_no',
        'state_id',
        'regional_id',
        'status',
        'last_login',
        'last_ip',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'deleted_at'        => 'datetime',
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'last_login'        => 'datetime',
            'status'            => 'integer',
        ];
    }

    public function country(): BelongsTo
    {
        // Country is derived via state relationship
        return $this->state?->country ?? $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function regional(): BelongsTo
    {
        return $this->belongsTo(Regional::class);
    }

    public function regionals(): HasMany
    {
        return $this->hasMany(Regional::class, 'center_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(\Modules\Student\Models\Student::class);
    }

    public function trainers(): BelongsToMany
    {
        return $this->belongsToMany(\Modules\Trainer\Models\Trainer::class, 'center_trainer')->withTimestamps();
    }

    /**
     * Batches (cohorts) run at this center.
     */
    public function batches(): HasMany
    {
        return $this->hasMany(\Modules\Course\Models\Batch::class);
    }

    /**
     * Courses this center offers, derived from its batches (distinct).
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(\Modules\Course\Models\Course::class, 'batches')
            ->distinct();
    }

    protected static function newFactory()
    {
        return \Modules\Center\database\factories\CenterFactory::new();
    }
}
