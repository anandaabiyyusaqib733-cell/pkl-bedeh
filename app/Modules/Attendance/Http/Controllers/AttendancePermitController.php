<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Http\Requests\ReviewAttendancePermitRequest;
use App\Modules\Attendance\Http\Requests\StoreAttendancePermitRequest;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Services\AttendancePermitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendancePermitController extends Controller
{
    public function store(
        StoreAttendancePermitRequest $request,
        AttendancePermitService $service,
    ): RedirectResponse {
        $storedPath = null;

        try {
            if ($request->hasFile('evidence')) {
                $storedPath = $request->file('evidence')->store('attendance/permits', 'local');

                if (! is_string($storedPath) || $storedPath === '') {
                    Log::warning('Attendance permit evidence could not be stored.', [
                        'user_id' => $request->user()->getKey(),
                    ]);

                    return back()->withInput()->withErrors([
                        'evidence' => 'Bukti tidak dapat disimpan. Pengajuan belum dibuat.',
                    ]);
                }
            }

            $service->submit($request->user(), [
                ...$request->safe()->except('evidence'),
                'evidence_path' => $storedPath,
            ]);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                try {
                    if (! Storage::disk('local')->delete($storedPath)) {
                        Log::warning('Unreferenced attendance permit evidence could not be removed.', [
                            'evidence_path' => $storedPath,
                            'user_id' => $request->user()->getKey(),
                        ]);
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }

        return redirect()->route('student.attendance.index')
            ->with('status', 'Pengajuan izin atau sakit berhasil dikirim.');
    }

    public function review(
        ReviewAttendancePermitRequest $request,
        AttendancePermitRequest $permit,
        AttendancePermitService $service,
    ): RedirectResponse {
        $data = $request->validated();
        $service->review(
            $request->user(),
            $permit,
            $data['decision'],
            $data['review_note'] ?? null,
        );

        return redirect()->route('monitoring.attendance.index', $request->query())
            ->with('status', 'Keputusan pengajuan berhasil disimpan.');
    }

    public function evidence(AttendancePermitRequest $permit): StreamedResponse
    {
        Gate::authorize('view', $permit);

        $path = $permit->evidence_path;
        abort_unless(
            is_string($path)
                && preg_match('/\Aattendance\/permits\/[A-Za-z0-9._-]+\z/', $path) === 1
                && Storage::disk('local')->exists($path),
            404,
        );

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $path,
            'permit-evidence-'.$permit->getKey().($extension !== '' ? '.'.$extension : ''),
        );
    }
}
