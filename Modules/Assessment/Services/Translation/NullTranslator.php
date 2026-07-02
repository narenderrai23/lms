<?php

namespace Modules\Assessment\Services\Translation;

use Illuminate\Support\Facades\Log;

/**
 * No-op translator: returns the source text unchanged. This is the safe default
 * so the whole pipeline (observer → job → storage → read) can be built and
 * exercised before a real provider + API key are configured. It logs each call
 * so you can see translations being "requested" in local/dev.
 */
class NullTranslator implements Translator
{
    public function translate(array $fields, string $from, string $to): array
    {
        Log::debug("NullTranslator: {$from} → {$to} (returning source unchanged)");

        return $fields;
    }
}
