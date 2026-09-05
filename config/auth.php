<?php

use App\Models\User;
use Modules\Center\Models\Center;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;

return [

    'defaults' => [
        'guard'     => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        // Default web guard — existing User model (admin uses this)
        'web' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        // Student guard
        'student' => [
            'driver'   => 'session',
            'provider' => 'students',
        ],

        // Trainer guard
        'trainer' => [
            'driver'   => 'session',
            'provider' => 'trainers',
        ],

        // Center guard
        'center' => [
            'driver'   => 'session',
            'provider' => 'center_users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model'  => env('AUTH_MODEL', User::class),
        ],

        'students' => [
            'driver' => 'eloquent',
            'model'  => Student::class,
        ],

        'trainers' => [
            'driver' => 'eloquent',
            'model'  => Trainer::class,
        ],

        'center_users' => [
            'driver' => 'eloquent',
            'model'  => Center::class,
        ],
    ],

    // Only the `web` (admin) guard has a password. Students, trainers and
    // centers sign in with a one-time code and their tables carry no password
    // column, so they have no reset broker.
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table'    => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire'   => 60,
            'throttle' => 60,
        ],



    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
