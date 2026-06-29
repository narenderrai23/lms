<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Assessment\Models\ModuleAssessment;

class CourseModule extends Model
{
    use HasFactory, SoftDeletes;

    // protected $table = 'course_modules';

    protected $fillable = [
        'course_id', 'title', 'summary', 'position', 'kind', 'requires_trainer_approval',
    ];

    protected function casts(): array
    {
        return [
            'requires_trainer_approval' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(CourseContent::class)->orderBy('position');
    }

    /**
     * The module's Assessment Test (at most one per module).
     */
    public function quiz(): HasOne
    {
        return $this->hasOne(ModuleAssessment::class);
    }
}
