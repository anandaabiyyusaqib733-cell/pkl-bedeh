<?php

namespace App\Modules\Feedback\Http\Controllers;

use App\Models\User;
use App\Modules\Feedback\Http\Requests\AdminFeedbackFilterRequest;
use App\Modules\Feedback\Http\Requests\UpdateAdminFeedbackStatusRequest;
use App\Modules\Feedback\Models\StudentFeedback;
use App\Modules\Feedback\Services\AdminFeedbackQueryService;
use App\Modules\Feedback\Services\AdminFeedbackStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminFeedbackController
{
    public function index(AdminFeedbackFilterRequest $request, AdminFeedbackQueryService $feedbackQuery): View
    {
        Gate::authorize('manage-users');

        return view('admin.feedback.index', $feedbackQuery->getIndexData($request->validated()));
    }

    public function show(StudentFeedback $feedback, AdminFeedbackQueryService $feedbackQuery): View
    {
        Gate::authorize('manage-users');

        return view('admin.feedback.show', [
            'feedback' => $feedbackQuery->loadForReview($feedback),
        ]);
    }

    public function updateStatus(
        UpdateAdminFeedbackStatusRequest $request,
        StudentFeedback $feedback,
        AdminFeedbackStatusService $statusService,
    ): RedirectResponse {
        Gate::authorize('manage-users');

        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        $statusService->update($admin, $feedback, $request->safe()->only(['status', 'internal_note']));

        return redirect()
            ->route('admin.feedback.show', $feedback)
            ->with('status', 'Status tindak lanjut berhasil diperbarui.');
    }
}
