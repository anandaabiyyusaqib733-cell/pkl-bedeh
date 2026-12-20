<?php

namespace App\Modules\Placements\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentSupervisorController
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->studentProfile()->first();
        abort_unless($profile, 403);

        $placement = $profile->placements()
            ->with('company')
            ->where('status', 'active')
            ->latest('starts_on')
            ->first();

        return view('student.supervisor', [
            'user' => $request->user(),
            'profile' => $profile,
            'placement' => $placement,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $request->user()->studentProfile()->first();
        abort_unless($profile, 403);

        $placement = $profile->placements()
            ->where('status', 'active')
            ->latest('starts_on')
            ->first();
        abort_unless($placement, 422, 'Siswa belum memiliki penempatan aktif.');

        $data = $request->validate([
            'industrial_supervisor_name' => ['required', 'string', 'max:255'],
            'industrial_supervisor_position' => ['nullable', 'string', 'max:255'],
            'industrial_supervisor_phone' => ['nullable', 'string', 'max:30'],
            'industrial_supervisor_email' => ['nullable', 'email', 'max:255'],
        ]);

        $placement->update($data);

        return back()->with('status', 'Informasi pembimbing industri berhasil diperbarui.');
    }
}
