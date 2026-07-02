<?php

namespace Modules\Assessment\Services\Translation;

/**
 * A machine-translation backend. Implementations translate the text fields of a
 * single question as one unit so context (question + options + explanation) can
 * be preserved by drivers that support it.
 *
 * The provider is intentionally abstracted: the shipped driver can be swapped
 * (config `assessment.translation.driver`) without touching the job/observer.
 */
interface Translator
{
    /**
     * Translate the given fields from one locale to another.
     *
     * @param  array<string, string|null>  $fields  keyed by question, option_a..option_d, explanation
     * @param  string  $from  BCP-47 / ISO locale of the source text (e.g. "en")
     * @param  string  $to  target locale (e.g. "hi")
     * @return array<string, string|null> the same keys, with translated values
     */
    public function translate(array $fields, string $from, string $to): array;
}
