<?php

namespace App\Modules\Students\Http\Controllers;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Services\EffectiveScheduleResolver;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'activation' => ['nullable', 'in:active,pending'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $searchPattern = '%'.mb_strtolower($search).'%';
        $profiles = StudentProfile::query()
            ->with(['user', 'schoolClass.academicYear', 'activePlacement.company', 'activePlacement.academicYear', 'activePlacement.schoolAdvisor'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(nis) LIKE ?', [$searchPattern])
                ->orWhereRaw('LOWER(nisn) LIKE ?', [$searchPattern])
                ->orWhereRaw('LOWER(full_name) LIKE ?', [$searchPattern])
                ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))))
            ->when($filters['class_id'] ?? null, fn ($query, $classId) => $query->where('school_class_id', $classId))
            ->when($filters['company_id'] ?? null, fn ($query, $companyId) => $query->whereHas(
                'activePlacement',
                fn ($placement) => $placement->where('company_id', $companyId),
            ))
            ->when(($filters['activation'] ?? null) === 'active', fn ($query) => $query->whereHas(
                'user',
                fn ($user) => $user->whereNotNull('activated_at')->where('is_active', true),
            ))
            ->when(($filters['activation'] ?? null) === 'pending', fn ($query) => $query->whereHas(
                'user',
                fn ($user) => $user->whereNull('activated_at')->where('is_active', false),
            ))
            ->orderBy('nis')
            ->paginate(25)
            ->withQueryString();

        return view('admin.students.index', [
            'profiles' => $profiles,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
            'companies' => Company::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('admin.students.form', [
            'profile' => null,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'nis' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z-]+$/', 'unique:users,nis'],
            'nisn' => ['required', 'digits:10', 'unique:student_profiles,nisn'],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['laki-laki', 'perempuan'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'address' => ['nullable', 'string', 'max:2000'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
        ]);

        DB::transaction(function () use ($data): void {
            $user = User::query()->create([
                'name' => $data['name'],
                'nis' => $data['nis'],
                'email' => $data['email'] ?? null,
                'password' => null,
                'role' => 'siswa',
                'is_active' => false,
                'activated_at' => null,
            ]);

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'nis' => $data['nis'],
                'nisn' => $data['nisn'],
                'full_name' => $data['name'],
                'gender' => $data['gender'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'school_class_id' => $data['school_class_id'],
                'academic_status' => 'active',
            ]);
        });

        return redirect()->route('students.index')->with('status', 'Data siswa berhasil ditambahkan.');
    }

    public function show(StudentProfile $student, EffectiveScheduleResolver $scheduleResolver): View
    {
        Gate::authorize('manage-users');

        $student->load([
            'user',
            'schedules',
            'schoolClass.academicYear',
            'placements.company',
            'placements.company.schedules',
            'placements.academicYear',
            'placements.schoolAdvisor',
        ]);

        return view('admin.students.show', [
            'student' => $student,
            'effectiveSchedule' => $scheduleResolver->forStudent($student),
        ]);
    }

    public function edit(StudentProfile $student): View
    {
        Gate::authorize('manage-users');

        return view('admin.students.form', [
            'profile' => $student,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, StudentProfile $student): RedirectResponse
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'nisn' => ['required', 'digits:10', Rule::unique('student_profiles', 'nisn')->ignore($student->id)],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['laki-laki', 'perempuan'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'address' => ['nullable', 'string', 'max:2000'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
        ]);

        DB::transaction(function () use ($student, $data): void {
            $student->update([
                'nisn' => $data['nisn'],
                'full_name' => $data['name'],
                'gender' => $data['gender'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'school_class_id' => $data['school_class_id'],
            ]);
            $student->user->update([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
            ]);
        });

        return redirect()->route('admin.students.show', $student)->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(StudentProfile $student): RedirectResponse
    {
        Gate::authorize('manage-users');
        $student->user()->delete();

        return redirect()->route('students.index')->with('status', 'Data siswa berhasil dihapus.');
    }
}
