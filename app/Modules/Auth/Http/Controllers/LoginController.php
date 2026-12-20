<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Models\User;
use App\Modules\Auth\Services\RoleDashboardRedirector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, RoleDashboardRedirector $dashboardRedirector): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $identifier = trim($validated['identifier']);
        $key = 'login:'.sha1(Str::lower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'identifier' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam '.$seconds.' detik.',
            ]);
        }

        if (str_contains($identifier, '@')) {
            $user = User::query()
                ->withRole('wali_kelas')
                ->whereRaw('LOWER(email) = ?', [Str::lower($identifier)])
                ->first();
        } else {
            $user = User::query()
                ->withRole('admin')
                ->whereRaw('LOWER(username) = ?', [Str::lower($identifier)])
                ->first();

            if (! $user) {
                $user = User::query()
                    ->withRole('siswa')
                    ->where('nis', $identifier)
                    ->first();
            }
        }

        $validCredentials = $user
            && $user->is_active
            && $user->activated_at !== null
            && $user->password !== null
            && Hash::check($validated['password'], $user->password);

        if (! $validCredentials) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'identifier' => 'Kredensial tidak valid atau akun tidak dapat digunakan.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $destination = $dashboardRedirector->destination($user) ?? '/';

        return redirect()->intended($destination);
    }
}
