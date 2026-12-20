<?php

namespace App\Modules\Placements\Http\Controllers;

use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\PlacementAudit;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentPlacementController
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');
        $placements = StudentPlacement::query()
            ->with(['studentProfile.user', 'company', 'academicYear'])
            ->when($request->query('search'), fn ($query, $search) => $query->whereHas('studentProfile', fn ($student) => $student
                ->where('nis', 'ilike', "%{$search}%")
                ->orWhere('full_name', 'ilike', "%{$search}%")))
            ->orderByDesc('starts_on')
            ->paginate(25)
            ->withQueryString();

        return view('admin.placements.index', ['placements' => $placements]);
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('admin.placements.form', [
            'placement' => null,
            'students' => StudentProfile::with('user')->orderBy('nis')->get(),
            'companies' => Company::where('status', 'active')->orderBy('name')->get(),
            'years' => AcademicYear::orderByDesc('starts_on')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate([
            'student_profile_id' => ['required', 'integer', 'exists:student_profiles,id'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'status' => ['required', Rule::in(['active', 'completed', 'cancelled'])],
            'industrial_supervisor_name' => ['nullable', 'string', 'max:255'],
            'industrial_supervisor_position' => ['nullable', 'string', 'max:255'],
            'industrial_supervisor_phone' => ['nullable', 'string', 'max:30'],
            'industrial_supervisor_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (($data['status'] ?? null) === 'active') {
            $exists = StudentPlacement::query()
                ->where('student_profile_id', $data['student_profile_id'])
                ->where('academic_year_id', $data['academic_year_id'])
                ->where('status', 'active')
                ->exists();
            if ($exists) {
                return back()->withInput()->withErrors(['student_profile_id' => 'Siswa sudah memiliki penempatan aktif pada tahun ajaran ini.']);
            }
        }

        DB::transaction(function () use ($data, $request): void {
            $placement = StudentPlacement::create($data);
            PlacementAudit::create([
                'student_placement_id' => $placement->id,
                'performed_by' => $request->user()?->id,
                'action' => 'created',
                'old_values' => null,
                'new_values' => $placement->getAttributes(),
            ]);
        });

        return redirect()->route('placements.index')->with('status', 'Penempatan siswa berhasil ditambahkan.');
    }

    public function show(StudentPlacement $placement): View
    {
        Gate::authorize('manage-users');
        $placement->load(['studentProfile.user', 'company.schedules', 'academicYear', 'audits.performer']);

        return view('admin.placements.show', ['placement' => $placement]);
    }

    public function edit(StudentPlacement $placement): View
    {
        Gate::authorize('manage-users');

        return view('admin.placements.form', [
            'placement' => $placement,
            'students' => StudentProfile::with('user')->orderBy('nis')->get(),
            'companies' => Company::where('status', 'active')->orderBy('name')->get(),
            'years' => AcademicYear::orderByDesc('starts_on')->get(),
        ]);
    }

    public function update(Request $request, StudentPlacement $placement): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate([
            'student_profile_id' => ['required', 'integer', 'exists:student_profiles,id'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'status' => ['required', Rule::in(['active', 'completed', 'cancelled'])],
            'industrial_supervisor_name' => ['nullable', 'string', 'max:255'],
            'industrial_supervisor_position' => ['nullable', 'string', 'max:255'],
            'industrial_supervisor_phone' => ['nullable', 'string', 'max:30'],
            'industrial_supervisor_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (($data['status'] ?? null) === 'active') {
            $exists = StudentPlacement::query()
                ->where('id', '!=', $placement->id)
                ->where('student_profile_id', $data['student_profile_id'])
                ->where('academic_year_id', $data['academic_year_id'])
                ->where('status', 'active')
                ->exists();
            if ($exists) {
                return back()->withInput()->withErrors(['student_profile_id' => 'Siswa sudah memiliki penempatan aktif pada tahun ajaran ini.']);
            }
        }

        DB::transaction(function () use ($placement, $data, $request): void {
            $old = $placement->getAttributes();
            $placement->update($data);
            PlacementAudit::create([
                'student_placement_id' => $placement->id,
                'performed_by' => $request->user()?->id,
                'action' => 'updated',
                'old_values' => $old,
                'new_values' => $placement->getAttributes(),
            ]);
        });

        return redirect()->route('placements.show', $placement)->with('status', 'Penempatan siswa berhasil diperbarui.');
    }

    public function destroy(StudentPlacement $placement): RedirectResponse
    {
        Gate::authorize('manage-users');
        $placement->delete();

        return redirect()->route('placements.index')->with('status', 'Penempatan siswa berhasil dihapus.');
    }
}
