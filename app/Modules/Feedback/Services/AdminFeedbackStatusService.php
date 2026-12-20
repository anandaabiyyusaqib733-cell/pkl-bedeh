<?php

namespace App\Modules\Feedback\Services;

use App\Models\User;
use App\Modules\Feedback\Models\StudentFeedback;
use Illuminate\Support\Facades\DB;

class AdminFeedbackStatusService
{
    /**
     * @param  array{status: string, internal_note?: string|null}  $data
     */
    public function update(User $admin, StudentFeedback $feedback, array $data): StudentFeedback
    {
        return DB::transaction(function () use ($admin, $feedback, $data): StudentFeedback {
            $lockedFeedback = StudentFeedback::query()
                ->lockForUpdate()
                ->findOrFail($feedback->getKey());
            $internalNote = trim((string) ($data['internal_note'] ?? ''));

            $lockedFeedback->forceFill([
                'status' => $data['status'],
                'internal_note' => $internalNote !== '' ? $internalNote : null,
                'status_updated_by_user_id' => $admin->getKey(),
                'status_updated_at' => now(config('app.timezone')),
            ])->save();

            return $lockedFeedback;
        });
    }
}
