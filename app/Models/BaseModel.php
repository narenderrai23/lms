<?php

namespace App\Models;

use App\Models\Traits\HasHashedMediaTrait;
use App\Models\Traits\HasTableColumns;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class BaseModel extends Model implements HasMedia
{
    use HasHashedMediaTrait, HasTableColumns, SoftDeletes;

    protected $guarded = [
        'id',
        'updated_at',
        '_token',
        '_method',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Fill the model with an array of attributes.
     *
     * @return $this
     *
     * @throws MassAssignmentException
     */
    public function fill(array $attributes)
    {
        unset($attributes['_token']);
        unset($attributes['_method']);

        return parent::fill($attributes);
    }

    /**
     * Create Converted copies of uploaded images.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->quality(100);

        $this->addMediaConversion('thumb300')
            ->width(400)
            ->height(400)
            ->quality(100);
    }

    /**
     * Get Status Label.
     */
    public function getStatusLabelAttribute()
    {
        return match ($this->attributes['status']) {
            '0' => '<span class="badge bg-danger">Inactive</span>',
            '1' => '<span class="badge bg-success">Active</span>',
            '2' => '<span class="badge bg-warning text-dark">Pending</span>',
            default => '<span class="badge bg-primary">Status:'.$this->status.'</span>',
        };
    }

    /**
     * Get Status Label as text.
     */
    public function getStatusLabelTextAttribute()
    {
        return match ($this->attributes['status']) {
            '0' => 'Inactive',
            '1' => 'Active',
            '2' => 'Pending',
            default => $this->status,
        };
    }

    /**
     * Set the 'Slug'.
     * If no value submitted 'Name' will be used as slug
     * str_slug helper method was used to format the text.
     */
    public function setSlugAttribute($value)
    {
        $this->attributes['slug'] = slug_format(trim($value));

        if (empty($value)) {
            $this->attributes['slug'] = slug_format(trim($this->attributes['name']));
        }
    }

    /**
     * Boot the model and attach event listeners.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // create a event to happen on creating
        static::creating(function ($table) {
            $table->created_by = Auth::id();
            $table->created_at = Carbon::now();
        });

        // create a event to happen on updating
        static::updating(function ($table) {
            $table->updated_by = Auth::id();
        });

        // create a event to happen on saving
        static::saving(function ($table) {
            $table->updated_by = Auth::id();
        });

        // create a event to happen on deleting
        static::deleting(function ($table) {
            $table->deleted_by = Auth::id();
            $table->save();
        });
    }

    /**
     * Scope a query to only include active models.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', '=', 1);
    }
}
