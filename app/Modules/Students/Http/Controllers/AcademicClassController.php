<?php

namespace App\Modules\Students\Http\Controllers;

use App\Models\User;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use App\Modules\Students\Services\ClassCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicClassController
{
    public function __construct(private readonly ClassCodeGenerator $codes) {}

    public function index(): View
    {
        Gate::authorize('manage-users');

        $classes = SchoolClass::with(['academicYear', 'wali'])->orderBy('name')->paginate(25);

        $studentCounts = StudentProfile::query()
            ->whereIn('school_class_id', $classes->pluck('id'))
            ->selectRaw('school_class_id, count(*) as total')
            ->groupBy('school_class_id')
            ->pluck('total', 'school_class_id');

        return view('admin.classes.index', [
            'classes' => $classes,
            'studentCounts' => $studentCounts,
            'withoutWali' => SchoolClass::query()->whereNull('wali_user_id')->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('admin.classes.form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate($this->rules($request), $this->messages());

        // Kode tidak pernah diambil dari request; hanya dibuat oleh generator.
        $class = DB::transaction(function () use ($data): SchoolClass {
            $class = $this->codes->persist(new SchoolClass, $data);
            $this->assignWaliRole($class->wali_user_id);

            return $class;
        });

        return redirect()->route('classes.index')
            ->with('status', "Kelas {$class->name} berhasil ditambahkan dengan kode {$class->code}.")
            ->with('highlight', $class->id);
    }

    public function edit(SchoolClass $class): View
    {
        Gate::authorize('manage-users');

        return view('admin.classes.form', $this->formData($class));
    }

    public function update(Request $request, SchoolClass $class): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $request->validate($this->rules($request, $class), $this->messages());

        $hadCode = filled($class->code);
        DB::transaction(function () use ($class, $data): void {
            $this->codes->persist($class, $data);
            $this->assignWaliRole($class->wali_user_id);
        });

        return redirect()->route('classes.index')
            ->with('status', $hadCode
                ? 'Kelas berhasil diperbarui.'
                : "Kelas berhasil diperbarui dan kode {$class->code} dibuat.")
            ->with('highlight', $class->id);
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        Gate::authorize('manage-users');
        $class->delete();

        return redirect()->route('classes.index')->with('status', 'Kelas berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function rules(Request $request, ?SchoolClass $class = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('school_classes', 'name')
                    ->where(fn ($query) => $query->where('academic_year_id', $request->input('academic_year_id')))
                    ->ignore($class?->id),
            ],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'wali_user_id' => [
                'nullable', 'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->whereIn('id', User::query()->withAnyRole(...$this->eligibleWaliRoles())->select('id'))),
                Rule::unique('school_classes', 'wali_user_id')->ignore($class?->id),
            ],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'name.unique' => 'Nama kelas sudah dipakai pada tahun ajaran ini.',
            'wali_user_id.unique' => 'Wali kelas ini sudah ditugaskan pada kelas lain.',
        ];
    }

    /** @return array<string, mixed> */
    private function formData(?SchoolClass $class): array
    {
        return [
            'class' => $class,
            'years' => AcademicYear::orderByDesc('starts_on')->get(),
            'waliClasses' => User::query()
                ->withAnyRole(...$this->eligibleWaliRoles())
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'assignedWali' => SchoolClass::query()
                ->whereNotNull('wali_user_id')
                ->when($class, fn ($query) => $query->where('id', '!=', $class->id))
                ->pluck('name', 'wali_user_id'),
        ];
    }

    private function assignWaliRole(?int $userId): void
    {
        if ($userId === null) {
            return;
        }

        $user = User::query()->findOrFail($userId);

        if ($user->hasRole('admin')) {
            $user->assignRole('wali_kelas');
        }
    }

    /** @return array<int, string> */
    private function eligibleWaliRoles(): array
    {
        return Schema::hasTable('user_roles')
            ? ['wali_kelas', 'admin']
            : ['wali_kelas'];
    }
}
