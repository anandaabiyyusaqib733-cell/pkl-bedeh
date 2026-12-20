<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Models\AccountActivationToken;
use App\Modules\Auth\Services\AccountActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class ActivationController
{
    public function create(?string $token = null): Response
    {
        return response()
            ->view('auth.activate', ['activationToken' => $token])
            ->withHeaders($this->privateHeaders());
    }

    public function verify(Request $request, AccountActivationService $service): RedirectResponse
    {
        $request->session()->forget('pending_student_activation');
        $validator = Validator::make($request->only(['nis', 'token']), [
            'nis' => ['required', 'string', 'max:20'],
            'token' => ['required', 'string', 'max:255'],
        ], [
            'nis.required' => 'Masukkan NIS Anda.',
            'nis.string' => 'Format NIS tidak valid.',
            'nis.max' => 'Format NIS tidak valid.',
            'token.required' => 'Masukkan kode aktivasi dari Admin.',
            'token.string' => 'Format kode aktivasi tidak valid.',
            'token.max' => 'Format kode aktivasi tidak valid.',
        ]);

        if ($validator->fails()) {
            $nis = $request->input('nis');

            return redirect()->route('activation.create')
                ->withErrors($validator)
                ->withInput(['nis' => is_string($nis) ? $nis : '']);
        }

        $validated = $validator->validated();
        $activation = $service->findForNisAndToken(
            trim($validated['nis']),
            strtolower(trim($validated['token'])),
        );

        if ($activation === null) {
            return redirect()->route('activation.create')
                ->withErrors([
                    'credentials' => 'NIS atau kode aktivasi tidak cocok, sudah tidak berlaku, atau akun telah aktif. Periksa kembali data dari Admin.',
                ])
                ->withInput(['nis' => trim($validated['nis'])]);
        }

        $request->session()->regenerate();
        $request->session()->put('pending_student_activation', [
            'user_id' => $activation->user_id,
            'activation_id' => $activation->id,
        ]);

        return redirect()->route('activation.password');
    }

    public function password(Request $request, AccountActivationService $service): Response|RedirectResponse
    {
        $activation = $this->pendingActivation($request, $service);

        if ($activation === null) {
            $request->session()->forget('pending_student_activation');

            return redirect()
                ->route('activation.create')
                ->withErrors([
                    'credentials' => 'Verifikasi aktivasi tidak berlaku lagi. Masukkan kembali NIS dan kode aktivasi.',
                ]);
        }

        return response()
            ->view('auth.activate-password')
            ->withHeaders($this->privateHeaders());
    }

    public function store(Request $request, AccountActivationService $service): RedirectResponse
    {
        $activation = $this->pendingActivation($request, $service);

        if ($activation === null) {
            $request->session()->forget('pending_student_activation');

            return redirect()
                ->route('activation.create')
                ->withErrors([
                    'credentials' => 'Verifikasi aktivasi tidak berlaku lagi. Masukkan kembali NIS dan kode aktivasi.',
                ]);
        }

        $validator = Validator::make($request->only(['password', 'password_confirmation']), [
            'password' => [
                'required',
                'string',
                'confirmed',
            ],
            'password_confirmation' => ['required', 'string'],
        ], [
            'password.required' => 'Masukkan password baru.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('activation.password')->withErrors($validator);
        }

        $pending = $request->session()->get('pending_student_activation');
        $activated = $service->activateVerifiedToken(
            $pending['user_id'],
            $pending['activation_id'],
            $validator->validated()['password'],
        );

        $request->session()->forget('pending_student_activation');

        if (! $activated) {
            return redirect()
                ->route('activation.create')
                ->withErrors([
                    'credentials' => 'Aktivasi tidak berhasil atau sudah tidak berlaku. Masukkan kembali NIS dan kode aktivasi.',
                ]);
        }

        $request->session()->regenerate();

        return redirect('/login')->with('status', 'Aktivasi berhasil. Silakan login dengan NIS dan password baru.');
    }

    private function pendingActivation(Request $request, AccountActivationService $service): ?AccountActivationToken
    {
        $pending = $request->session()->get('pending_student_activation');

        if (
            ! is_array($pending)
            || ! isset($pending['user_id'], $pending['activation_id'])
            || ! is_int($pending['user_id'])
            || ! is_int($pending['activation_id'])
        ) {
            return null;
        }

        return $service->findUsableForUser($pending['user_id'], $pending['activation_id']);
    }

    /**
     * @return array<string, string>
     */
    private function privateHeaders(): array
    {
        return [
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
}
