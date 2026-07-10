<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public function send(string $mobile, string $message): bool
    {
        try {

            $response = Http::withoutVerifying()
                ->timeout(30)
                ->get(config('services.sms.url'), [
                    'user'      => config('services.sms.username'),
                    'key'       => config('services.sms.password'),
                    'senderid'  => config('services.sms.sender'),
                    'mobile'    => $mobile,
                    'message'   => $message,
                    'accusage'  => config('services.sms.accusage'),
                ]);

            Log::info('SMS Response', [
                'mobile' => $mobile,
                'response' => $response->body(),
            ]);

            return $response->successful();

        } catch (\Exception $e) {

            Log::error('SMS Sending Failed', [
                'mobile' => $mobile,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}