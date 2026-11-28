<?php

namespace Modules\Student\database\factories;

use App\Models\Model;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Center\Models\Center;
use Modules\Student\Models\Student;

/**
 * @extends Factory<Model>
 */
class StudentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => Carbon::now(),
            'mobile' => $this->faker->numerify('9#########'),
            'gender' => $this->faker->randomElement(['male', 'female', 'other']),
            'date_of_birth' => $this->faker->date('Y-m-d', '-18 years'),
            'address' => $this->faker->address(),
            'enrollment_number' => $this->faker->unique()->bothify('STU######'),
            // center_id is required: reuse an existing center, else create one
            // (keeps the factory usable in tests with an empty DB).
            'center_id' => Center::query()->inRandomOrder()->value('id')
                ?? Center::factory(),
            'status' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
