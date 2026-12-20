<?php

namespace App\Modules\Authorization\Http\Controllers;

use App\Models\User;
use App\Modules\Auth\Models\AccountActivationToken;
use App\Modules\Auth\Services\AccountActivationService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminActivationController
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-activations');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:not_issued,active,expired,revoked,activated'],
        ]);
        $status = $filters['status'] ?? '';
        $users = User::query()
            ->withRole('siswa')
            ->with(['studentProfile.schoolClass', 'accountActivationTokens'])
            ->when(($filters['search'] ?? '') !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($filters): void {
                $query->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('nis', 'like', '%'.$filters['search'].'%');
            }))
            ->when($status === 'not_issued', fn (Builder $query) => $query
                ->whereNull('activated_at')
                ->whereDoesntHave('accountActivationTokens'))
            ->when($status === 'active', fn (Builder $query) => $this->whereHasTokenStatus($query, '>', now()))
            ->when($status === 'expired', fn (Builder $query) => $this->whereHasTokenStatus($query, '<=', now()))
            ->when($status === 'revoked', fn (Builder $query) => $query
                ->whereNull('activated_at')
                ->whereDoesntHave('accountActivationTokens', fn (Builder $tokens) => $tokens
                    ->whereNull('used_at')->where('expires_at', '>', now()))
                ->whereHas('accountActivationTokens', fn (Builder $tokens) => $tokens->whereNotNull('used_at')))
            ->when($status === 'activated', fn (Builder $query) => $query->whereNotNull('activated_at'))
            ->orderBy('nis')
            ->paginate(50)
            ->withQueryString();

        $users->getCollection()->each(function (User $user): void {
            $latestToken = $user->accountActivationTokens->sortByDesc('id')->first();
            $user->setAttribute('activation_status', $this->statusLabel($user, $latestToken));
            $user->setRelation('latestActivationToken', $latestToken);
        });

        return view('admin.activations.index', [
            'users' => $users,
            'status' => $status,
            'counts' => [
                'not_issued' => User::query()->withRole('siswa')->whereNull('activated_at')
                    ->whereDoesntHave('accountActivationTokens')->count(),
                'active' => $this->countTokenStatus('>', now()),
                'expired' => $this->countTokenStatus('<=', now()),
                'revoked' => User::query()->withRole('siswa')->whereNull('activated_at')
                    ->whereHas('accountActivationTokens', fn (Builder $tokens) => $tokens->whereNotNull('used_at'))
                    ->count(),
                'activated' => User::query()->withRole('siswa')->whereNotNull('activated_at')->count(),
            ],
        ]);
    }

    public function issue(Request $request, User $user, AccountActivationService $service): Response|RedirectResponse
    {
        Gate::authorize('manage-activations');
        $request->validate(['confirm' => ['required', 'accepted']]);
        abort_unless($user->hasRole('siswa'), 404);

        try {
            $token = $service->issue($user);
        } catch (DomainException $exception) {
            return back()->withErrors(['activation' => $exception->getMessage()]);
        }

        $expiresAt = AccountActivationToken::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->firstOrFail()
            ->expires_at;

        return response()
            ->view('admin.activations.issued', [
                'user' => $user,
                'activationUrl' => route('activation.create', ['token' => $token]),
                'expiresAt' => $expiresAt,
            ])
            ->withHeaders($this->privateTokenHeaders());
    }

    public function issueMissing(Request $request, AccountActivationService $service): RedirectResponse|StreamedResponse
    {
        Gate::authorize('manage-activations');
        $request->validate(['confirm' => ['required', 'accepted']]);

        $users = User::query()
            ->withRole('siswa')
            ->where('is_active', false)
            ->whereNull('activated_at')
            ->whereDoesntHave('accountActivationTokens')
            ->orderBy('nis')
            ->get();

        if ($users->isEmpty()) {
            return back()->with('status', 'Tidak ada akun tanpa riwayat token untuk dibuatkan token.');
        }

        try {
            $issued = $service->issueMany($users);
        } catch (DomainException $exception) {
            return back()->withErrors(['activation' => $exception->getMessage()]);
        }

        return response()->streamDownload(function () use ($issued): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new RuntimeException('Tidak dapat membuka aliran unduhan aktivasi.');
            }

            try {
                if (fputcsv($output, ['NIS', 'Nama siswa', 'Tautan aktivasi', 'Berlaku sampai'], ',', '"', '') === false) {
                    throw new RuntimeException('Tidak dapat menulis judul file distribusi aktivasi.');
                }
                foreach ($issued as $entry) {
                    if (fputcsv($output, [
                        $entry['nis'],
                        $entry['name'],
                        route('activation.create', ['token' => $entry['token']]),
                        $entry['expires_at']->format('Y-m-d H:i:s'),
                    ], ',', '"', '') === false) {
                        throw new RuntimeException('Tidak dapat menulis baris file distribusi aktivasi.');
                    }
                }
            } finally {
                fclose($output);
            }
        }, 'kode-aktivasi-siswa.csv', $this->privateTokenHeaders());
    }

    public function revoke(Request $request, User $user, AccountActivationService $service): RedirectResponse
    {
        Gate::authorize('manage-activations');
        $request->validate(['confirm' => ['required', 'accepted']]);
        abort_unless($user->hasRole('siswa'), 404);

        $revokedCount = $service->revoke($user);

        return back()->with('status', $revokedCount > 0
            ? 'Token aktivasi aktif berhasil dicabut.'
            : 'Tidak ada token aktivasi aktif untuk dicabut.');
    }

    private function whereHasTokenStatus(Builder $query, string $operator, mixed $time): Builder
    {
        return $query->whereNull('activated_at')
            ->whereHas('accountActivationTokens', fn (Builder $tokens) => $tokens
                ->whereNull('used_at')
                ->where('expires_at', $operator, $time));
    }

    private function countTokenStatus(string $operator, mixed $time): int
    {
        return User::query()
            ->withRole('siswa')
            ->whereNull('activated_at')
            ->whereHas('accountActivationTokens', fn (Builder $tokens) => $tokens
                ->whereNull('used_at')
                ->where('expires_at', $operator, $time))
            ->count();
    }

    private function statusLabel(User $user, ?AccountActivationToken $token): string
    {
        if ($user->activated_at !== null) {
            return 'Sudah diaktivasi';
        }
        if ($token === null) {
            return 'Belum dibuat token';
        }
        if ($token->used_at !== null) {
            return 'Token dicabut';
        }
        if ($token->expires_at->isPast()) {
            return 'Token kedaluwarsa';
        }

        return 'Token aktif';
    }

    private function privateTokenHeaders(): array
    {
        return [
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
}
