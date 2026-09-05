<?php

return [
    'name' => 'Attendance',

    'full_day_minutes' => (int) env('ATTENDANCE_FULL_DAY_MINUTES', 540), // 9 hours
    'half_day_minutes' => (int) env('ATTENDANCE_HALF_DAY_MINUTES', 270), // 4.5 hours

    'device_api' => [
        // ATTENDANCE_DEVICE_URL is the vendor's documented base and already ends
        // in /api/v2/WebAPI; ATTENDANCE_DEVICE_API_URL is the older host-only
        // name. BiometricDeviceClient accepts either form.
        'base_url' => env('ATTENDANCE_DEVICE_URL', env('ATTENDANCE_DEVICE_API_URL')),
        'key'      => env('ATTENDANCE_DEVICE_API_KEY'),
        'timeout'  => (int) env('ATTENDANCE_DEVICE_API_TIMEOUT', 120),
    ],

    'device_offsets' => [],
];
