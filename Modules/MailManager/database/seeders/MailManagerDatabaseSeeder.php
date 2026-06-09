<?php

namespace Modules\MailManager\database\seeders;

use Illuminate\Database\Seeder;
use Modules\MailManager\Models\EmailTemplate;

class MailManagerDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'key'     => 'welcome',
                'name'    => 'Welcome Email',
                'subject' => 'Welcome to {{ app_name }}, {{ name }}!',
                'body'    => "<p>Hi {{ name }},</p>\n<p>Welcome to {{ app_name }}. We're glad to have you on board.</p>\n<p>Your registered email is {{ email }} and your mobile number is {{ mobile }}.</p>\n<p>Regards,<br>{{ app_name }} Team</p>",
            ],
            [
                'key'     => 'password_reset',
                'name'    => 'Password Reset',
                'subject' => 'Reset your {{ app_name }} password',
                'body'    => "<p>Hi {{ name }},</p>\n<p>We received a request to reset your password. Use the link below:</p>\n<p>{{ reset_url }}</p>\n<p>If you didn't request this, you can ignore this email.</p>",
            ],
        ];

        foreach ($templates as $template) {
            EmailTemplate::query()->updateOrCreate(
                ['key' => $template['key']],
                $template + ['status' => 1]
            );
        }

        if (! app()->runningUnitTests()) {
            $this->command?->info('  ✓ Email templates seeded ('.count($templates).' records).');
        }
    }
}
