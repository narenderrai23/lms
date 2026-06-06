<?php

namespace Modules\MailManager\database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\MailManager\Models\EmailTemplate;

class EmailTemplateFactory extends Factory
{
    protected $model = EmailTemplate::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);

        return [
            'name'    => ucwords($name),
            'key'     => str($name)->slug('_'),
            'subject' => $this->faker->sentence(),
            'body'    => '<p>Hello {{ name }},</p><p>'.$this->faker->paragraph().'</p>',
            'status'  => 1,
        ];
    }
}
