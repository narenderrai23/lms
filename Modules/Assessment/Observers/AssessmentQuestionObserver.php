<?php

namespace Modules\Assessment\Observers;

use Modules\Assessment\Jobs\TranslateAssessmentQuestion;
use Modules\Assessment\Models\AssessmentQuestion;

/**
 * Kicks off auto-translation whenever a question's English content lands. One
 * hook covers every write path — manual add/edit, the Livewire manager, the
 * xlsx importer and the seeder — so no controller needs to know about
 * translation. Jobs are dispatched after the DB commit, so the xlsx importer's
 * transaction (and any other) is durable before the queue picks them up.
 */
class AssessmentQuestionObserver
{
    public function created(AssessmentQuestion $question): void
    {
        $this->queueTranslation($question);
    }

    public function updated(AssessmentQuestion $question): void
    {
        // Only re-translate when the translatable English text actually changed;
        // editing position/topic/difficulty alone shouldn't burn translation calls.
        if ($question->wasChanged(AssessmentQuestion::TRANSLATABLE)) {
            $this->queueTranslation($question);
        }
    }

    private function queueTranslation(AssessmentQuestion $question): void
    {
        if (! config('assessment.translation.enabled', true)) {
            return;
        }

        TranslateAssessmentQuestion::dispatch($question->id)->afterCommit();
    }
}
