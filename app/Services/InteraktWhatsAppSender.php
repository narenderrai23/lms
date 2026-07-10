<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends WhatsApp template messages via Interakt's public message API
 * (https://api.interakt.ai/v1/public/message/).
 */
class InteraktWhatsAppSender
{
    public function __construct(
        private readonly ?string $apiKey = null,
    ) {}

    /**
     * @param  array<int, string>  $bodyValues  Template placeholder values, in order.
     */
    public function sendTemplate(
        string $countryCode,
        string $phoneNumber,
        string $templateName,
        array $bodyValues,
        ?string $callbackData = null,
        string $languageCode = 'en',
    ): void {
        $apiKey = $this->apiKey ?? config('services.interakt.api_key');

        if (! $apiKey) {
            throw new RuntimeException('Interakt API key is not configured (INTERAKT_API_KEY).');
        }

        $response = Http::withHeaders(['Authorization' => 'Basic '.$apiKey])
            ->post('https://api.interakt.ai/v1/public/message/', [
                'countryCode' => $countryCode,
                'phoneNumber' => $phoneNumber,
                'callbackData' => $callbackData,
                'type' => 'Template',
                'template' => [
                    'name' => $templateName,
                    'languageCode' => $languageCode,
                    'bodyValues' => $bodyValues,
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException("Interakt API request failed ({$response->status()}): {$response->body()}");
        }
    }
}
