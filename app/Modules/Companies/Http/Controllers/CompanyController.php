<?php

namespace App\Modules\Companies\Http\Controllers;

use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Services\CompanyCodeGenerator;
use App\Modules\Placements\Services\EffectiveScheduleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');
        $companies = Company::query()
            ->when($request->query('search'), fn ($query, $search) => $query->where(fn ($query) => $query
                ->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%'])
                ->orWhereRaw('LOWER(code) LIKE ?', ['%'.mb_strtolower($search).'%'])))
            ->withCount(['placements as active_students_count' => fn ($query) => $query->where('status', 'active')])
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.companies.index', ['companies' => $companies]);
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('admin.companies.form', ['company' => null]);
    }

    public function store(Request $request, CompanyCodeGenerator $codeGenerator): RedirectResponse
    {
        Gate::authorize('manage-users');
        // Kode perusahaan sengaja tidak divalidasi/diterima dari input: dibuat oleh sistem.
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'pic_phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'additional_info' => ['nullable', 'string', 'max:2000'],
        ]);
        $company = $codeGenerator->create($data);

        return redirect()->route('companies.index')->with('status', 'Perusahaan berhasil ditambahkan. Kode perusahaan: '.$company->code.'.');
    }

    public function show(Company $company, EffectiveScheduleResolver $scheduleResolver): View
    {
        Gate::authorize('manage-users');
        $company->load([
            'schedules',
            'placements' => fn ($query) => $query
                ->where('status', 'active')
                ->with([
                    'studentProfile.user',
                    'studentProfile.schoolClass',
                    'academicYear',
                    'schoolAdvisor',
                ])
                ->orderBy('student_profile_id'),
        ]);

        return view('admin.companies.show', [
            'company' => $company,
            'effectiveSchedule' => $scheduleResolver->forCompany($company),
        ]);
    }

    public function edit(Company $company): View
    {
        Gate::authorize('manage-users');

        return view('admin.companies.form', ['company' => $company]);
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        Gate::authorize('manage-users');
        // Kode tidak divalidasi dan tidak pernah ikut di-update.
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'pic_phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'additional_info' => ['nullable', 'string', 'max:2000'],
        ]);
        $company->update($data);

        return redirect()->route('companies.show', $company)->with('status', 'Perusahaan berhasil diperbarui.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        Gate::authorize('manage-users');
        $company->delete();

        return redirect()->route('companies.index')->with('status', 'Perusahaan berhasil dihapus.');
    }
}
