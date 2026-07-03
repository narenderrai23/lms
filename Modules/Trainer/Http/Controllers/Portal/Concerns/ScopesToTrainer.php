<?php

namespace Modules\Trainer\Http\Controllers\Portal\Concerns;

use Illuminate\Support\Facades\Auth;
use Modules\Course\Models\Batch;
use Modules\Trainer\Models\Trainer;

/**
 * Shared scoping for the trainer portal. A trainer works with the students,
 * batches and classes of the centers they are assigned to.
 */
trait ScopesToTrainer
{
    protected function trainer(): Trainer
    {
        return Auth::guard('trainer')->user();
    }

    /** IDs of the centers this trainer is assigned to. */
    protected function centerIds(?Trainer $trainer = null): array
    {
        $trainer ??= $this->trainer();

        return $trainer->centers()->pluck('centers.id')->map('intval')->all();
    }

    /** IDs of the batches that run at this trainer's centers. */
    protected function batchIds(?Trainer $trainer = null): array
    {
        return Batch::whereIn('center_id', $this->centerIds($trainer))
            ->pluck('id')
            ->map('intval')
            ->all();
    }
}
