<?php

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Placements\Services\EffectiveScheduleResolver;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentScheduleController extends Controller
{
    public function edit(StudentProfile $student, EffectiveScheduleResolver $scheduleResolver): View
    {
        Gate::authorize('manage-users');
        $student->load(['user', 'schedules', 'activePlacement.company.schedules']);

        return view('admin.students.schedule', [
            'student' => $student,
            'scheduleRows' => $student->schedules->keyBy('day_of_week'),
            'effectiveSchedule' => $scheduleResolver->forStudent($student),
        ]);
    }

    public function update(Request $request, StudentProfile $student): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate([
            'days' => ['required', 'array:1,2,3,4,5,6,7', 'size:7'],
            'days.*' => ['required', 'array:is_operational,clock_in,clock_out,break_start,break_end'],
            'days.*.is_operational' => ['nullable', 'boolean'],
            'days.*.clock_in' => ['nullable', 'date_format:H:i'],
            'days.*.clock_out' => ['nullable', 'date_format:H:i'],
            'days.*.break_start' => ['nullable', 'date_format:H:i'],
            'days.*.break_end' => ['nullable', 'date_format:H:i'],
        ]);

        DB::transaction(function () use ($student, $data): void {
            foreach ($data['days'] as $day => $values) {
                $student->schedules()->updateOrCreate(
                    ['day_of_week' => (int) $day],
                    [
                        'is_operational' => isset($values['is_operational']),
                        'clock_in' => $values['clock_in'] ?? null,
                        'clock_out' => $values['clock_out'] ?? null,
                        'break_start' => $values['break_start'] ?? null,
                        'break_end' => $values['break_end'] ?? null,
                    ],
                );
            }
        });

        return redirect()->route('students.schedule.edit', $student)->with('status', 'Jadwal individual siswa berhasil disimpan.');
    }

    public function destroy(StudentProfile $student): RedirectResponse
    {
        Gate::authorize('manage-users');
        $student->schedules()->delete();

        return redirect()->route('admin.students.show', $student)->with('status', 'Jadwal individual dihapus. Jadwal perusahaan atau default akan digunakan.');
    }
}
