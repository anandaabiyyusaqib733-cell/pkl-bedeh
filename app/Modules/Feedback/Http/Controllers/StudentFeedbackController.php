<?php

namespace App\Modules\Feedback\Http\Controllers;

use App\Modules\Feedback\Http\Requests\StoreStudentFeedbackRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentFeedbackController
{
    public function index(Request $request): View
    {
        $profile = $request->user()->studentProfile()->firstOrFail();

        return view('student.feedback.index', [
            'profile' => $profile,
            'feedbackItems' => $profile->feedback()
                ->latest('created_at')
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function store(StoreStudentFeedbackRequest $request): RedirectResponse
    {
        $profile = $request->user()->studentProfile()->firstOrFail();
        $profile->feedback()->create($request->safe()->only(['category', 'subject', 'message']));

        return redirect()
            ->route('student.feedback.index')
            ->with('status', 'Kritik & saran berhasil dikirim.');
    }
}
