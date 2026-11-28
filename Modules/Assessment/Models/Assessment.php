<?php

namespace Modules\Assessment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Assessment\database\factories\AssessmentFactory;

class Assessment extends BaseModel
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Create a new factory instance for the model.
     *
     * @return Factory
     */
    protected static function newFactory()
    {
        return AssessmentFactory::new();
    }
}
