<?php

namespace Modules\Center\database\seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Modules\Center\Models\Center;
use Modules\Center\Models\State;

/**
 * Seed a set of demo centers with inline data (no CSV required).
 *
 * This is the CSV-free alternative to {@see CenterMasterSeeder}, which imports
 * from public/center_master.csv. Use this when that file is unavailable but you
 * still want realistic centers for local testing / the trainer & student flows.
 *
 * Run:
 *   php artisan db:seed --class="Modules\\Center\\database\\seeders\\CenterSeeder"
 *
 * Idempotent — keyed on the (unique) center code, so re-running updates in place.
 */
class CenterSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // Resolve state ids by name (states are seeded by StateSeeder). Any state
        // not found simply leaves state_id null — the center is still valid.
        $states = State::pluck('id', 'name');

        $centers = [
            [
                'code'        => 'IMAKA',
                'name'        => 'Pune — Kalyani Nagar Center',
                'mobile'      => '9020000001',
                'email'       => 'pune.center@example.com',
                'address'     => 'Kalyani Nagar, Pune',
                'city'        => 'Pune',
                'state'       => 'Maharashtra',
                'gst_no'      => '27ABCDE1234F1Z5',
            ],
            [
                'code'        => 'IDECO',
                'name'        => 'Delhi — Connaught Place Center',
                'mobile'      => '9020000002',
                'email'       => 'delhi.center@example.com',
                'address'     => 'Connaught Place, New Delhi',
                'city'        => 'Delhi',
                'state'       => 'Delhi',
                'gst_no'      => null,
            ],
            [
                'code'        => 'IKAKO',
                'name'        => 'Bangalore — Koramangala Center',
                'mobile'      => '9020000003',
                'email'       => 'bangalore.center@example.com',
                'address'     => 'Koramangala, Bengaluru',
                'city'        => 'Bangalore',
                'state'       => 'Karnataka',
                'gst_no'      => '29ABCDE1234F1Z5',
            ],
            [
                'code'        => 'IWESA',
                'name'        => 'Kolkata — Salt Lake Center',
                'mobile'      => '9020000004',
                'email'       => 'kolkata.center@example.com',
                'address'     => 'Salt Lake City, Kolkata',
                'city'        => 'Kolkata',
                'state'       => 'West Bengal',
                'gst_no'      => null,
            ],
            [
                'code'        => 'ITEBA',
                'name'        => 'Hyderabad — Banjara Hills Center',
                'mobile'      => '9020000005',
                'email'       => 'hyderabad.center@example.com',
                'address'     => 'Banjara Hills, Hyderabad',
                'city'        => 'Hyderabad',
                'state'       => 'Telangana',
                'gst_no'      => '36ABCDE1234F1Z5',
            ],
            [
                'code'        => 'IRAMA',
                'name'        => 'Jaipur — Malviya Nagar Center',
                'mobile'      => '9020000006',
                'email'       => 'jaipur.center@example.com',
                'address'     => 'Malviya Nagar, Jaipur',
                'city'        => 'Jaipur',
                'state'       => 'Rajasthan',
                'gst_no'      => null,
            ],
        ];

        foreach ($centers as $center) {
            Center::query()->updateOrCreate(
                ['code' => $center['code']],
                [
                    'name'        => $center['name'],
                    'mobile'      => $center['mobile'],
                    'email'       => $center['email'],
                    'address'     => $center['address'],
                    'city'        => $center['city'],
                    'state_id'    => $states[$center['state']] ?? null,
                    'gst_no'      => $center['gst_no'],
                    'role'        => 'manager',
                    'status'      => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]
            );
        }

        if (! app()->runningUnitTests()) {
            $this->command?->info('  ✓ Demo centers seeded ('.count($centers).' records).');
        }
    }
}
