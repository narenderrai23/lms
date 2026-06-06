<?php

namespace Modules\Center\database\seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Modules\Center\Models\Center;

class CenterLoginSeeder extends Seeder
{
    /**
     * A Center is now its own authenticatable login (the former CenterUser was
     * merged in). Give the first seeded center known demo credentials so the
     * center portal is testable.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $center = Center::orderBy('id')->first();

        if (! $center) {
            $this->command?->warn('No centers found — skipping center login seed.');

            return;
        }

        $center->forceFill([
            'email'             => 'center@center.com',
            'email_verified_at' => $now,
            'password'          => 'center', // hashed via the model cast
            'role'              => 'manager',
            'status'            => 1,
        ])->save();

        if (! app()->runningUnitTests()) {
            $this->command?->info('Center login seeded: center@center.com / center');
        }
    }
}
