<?php

namespace App\Modules\Companies\Http\Controllers;

use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Services\EffectiveScheduleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CompanyScheduleController
{
    public function edit(Company $company, EffectiveScheduleResolver $scheduleResolver): View
    {
        Gate::authorize('manage-users');
        $company->load(['schedules']);

        return view('admin.companies.schedule', [
            'company' => $company,
            'scheduleRows' => $company->schedules->keyBy('day_of_week'),
            'effectiveSchedule' => $scheduleResolver->forCompany($company),
        ]);
    }

    public function update(Request $request, Company $company): RedirectResponse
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

        DB::transaction(function () use ($company, $data): void {
            foreach ($data['days'] as $day => $values) {
                $company->schedules()->updateOrCreate(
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

        return redirect()->route('companies.schedule.edit', $company)->with('status', 'Jadwal perusahaan berhasil disimpan.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        Gate::authorize('manage-users');
        $company->schedules()->delete();

        return redirect()->route('companies.schedule.edit', $company)->with('status', 'Jadwal perusahaan dikembalikan ke jadwal default.');
    }
}
