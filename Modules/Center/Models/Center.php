<?php

namespace Modules\Center\Models;

use App\Models\BaseModel;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Foundation\Auth\Access\Authorizable as AuthorizableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * A Center is also the authenticatable login for its staff (the former
 * CenterUser was merged in): it uses the `center` guard and the
 * center_password_reset_tokens broker.
 *
 * Authorizable is required, not optional: Spatie registers its permission
 * check as a Gate callback typed against Authorizable, so without it every
 * `can:` on a center route dies with a TypeError rather than returning false.
 * Trainer gets this for free from Foundation\Auth\User; Center is assembled
 * from the individual traits and has to opt in.
 */
class Center extends BaseModel implements AuthenticatableContract, AuthorizableContract, CanResetPasswordContract
{
    use AuthenticatableTrait;
    use AuthorizableTrait;
    use CanResetPasswordTrait;
    use HasFactory;
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    // protected $table = 'centers';

    /**
     * Spatie resolves this model's roles and permissions on the `center`
     * guard. Distinct from Authenticatable's $guard property.
     */
    protected string $guard_name = 'center';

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
