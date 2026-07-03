<?php

namespace Modules\Course\database\factories;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Modules\Course\Models\Batch>
 */
class BatchFactory extends Factory
{
    protected $model = \Modules\Course\Models\Batch::class;

    public function definition()
    {
        return [
            'code'       => strtoupper($this->faker->unique()->bothify('B-####')),
            'name'       => 'Batch '.$this->faker->unique()->numberBetween(1000, 9999),
            'start_date' => Carbon::now(),
            'end_date'   => Carbon::now()->addWeeks(12),
            'capacity'   => $this->faker->numberBetween(20, 60),
            'status'     => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
