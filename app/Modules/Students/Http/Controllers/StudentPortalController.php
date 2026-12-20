<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Placements\Services\EffectiveScheduleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StudentPortalController
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $profile = $user->studentProfile()->with([
            'schoolClass.academicYear',
        ])->first();
        abort_unless($profile, 403);

        $placement = $profile->placements()
            ->with(['company', 'academicYear'])
            ->where('status', 'active')
            ->latest('starts_on')
            ->first();

        return view('student.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'placement' => $placement,
        ]);
    }

    public function profile(Request $request): View
    {
        $profile = $request->user()->studentProfile()->with('schoolClass.academicYear')->first();
        abort_unless($profile, 403);

        return view('student.profile', ['user' => $request->user(), 'profile' => $profile]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $profile = $request->user()->studentProfile()->first();
        abort_unless($profile, 403);

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$request->user()->id],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);

        $profile->update([
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        $request->user()->update([
            'email' => $data['email'] ?? null,
        ]);

        return back()->with('status', 'Data profil berhasil diperbarui.');
    }

    public function pkl(Request $request, EffectiveScheduleResolver $scheduleResolver): View
    {
        $profile = $request->user()->studentProfile()->with('schoolClass.academicYear')->first();
        abort_unless($profile, 403);

        $placement = $profile->placements()
            ->with(['company.schedules', 'academicYear'])
            ->where('status', 'active')
            ->latest('starts_on')
            ->first();

        return view('student.pkl', [
            'user' => $request->user(),
            'profile' => $profile,
            'placement' => $placement,
            'effectiveSchedule' => $scheduleResolver->forStudent($profile, $placement),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->studentProfile()->exists(), 403);

        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.'], 'password');
        }

        $user->forceFill(['password' => $data['password']])->save();

        return back()->with('password_status', 'Password berhasil diperbarui.');
    }
}
