<?php

namespace Modules\Course\database\factories;

use App\Models\Model;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Course\Models\Course;

/**
 * @extends Factory<Model>
 */
class CourseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Course::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $title = $this->faker->unique()->words(2, true);

        return [
            'title' => $title,
            // Required + unique on courses; generate one so factory-made courses are valid.
            'code' => strtoupper($this->faker->unique()->bothify('C-####')),
            'slug' => Str::slug($title),
            'description' => $this->faker->paragraph,
            'status' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
