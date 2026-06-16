<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

Artisan::command('send-mail', function () {

    Mail::raw(
        'Congrats for sending test email with Mailtrap!',
        function ($message) {
            $message->to('n90794306@gmail.com')
                ->subject('You are awesome!');
        }
    );

    $this->info('Email sent successfully!');
})->purpose('Send Mail');