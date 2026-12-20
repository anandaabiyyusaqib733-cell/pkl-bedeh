<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Models\AccountActivationToken;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AccountActivationService
{
    public function issue(User $user): string
    {
        return DB::transaction(function () use ($user): string {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            return $this->issueForLockedUser($lockedUser)['token'];
        });
    }

    /**
     * @return array<int, array{user_id: int, name: string, nis: string, token: string, expires_at: Carbon}>
     */
    public function issueMany(Collection $users): array
    {
        return DB::transaction(function () use ($users): array {
            $issued = [];
            foreach ($users as $user) {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $token = $this->issueForLockedUser($lockedUser);
                $issued[] = [
                    'user_id' => $lockedUser->id,
                    'name' => $lockedUser->name,
                    'nis' => $lockedUser->nis,
                    ...$token,
                ];
            }

            return $issued;
        });
    }

    public function revoke(User $user): int
    {
        return DB::transaction(function () use ($user): int {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            return AccountActivationToken::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->update(['used_at' => now()]);
        });
    }

    public function findUsable(string $rawToken): ?AccountActivationToken
    {
        $activation = AccountActivationToken::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $rawToken))
            ->first();

        return $activation?->isUsable() ? $activation : null;
    }

    public function findForNisAndToken(string $nis, string $rawToken): ?AccountActivationToken
    {
        $activation = $this->findUsable($rawToken);
        $user = $activation?->user;

        if (
            $user === null
            || ! $user->hasRole('siswa')
            || $user->is_active
            || $user->activated_at !== null
            || ! hash_equals((string) $user->nis, $nis)
        ) {
            return null;
        }

        return $activation;
    }

    public function findUsableForUser(int $userId, int $activationId): ?AccountActivationToken
    {
        $activation = AccountActivationToken::query()
            ->with('user')
            ->whereKey($activationId)
            ->where('user_id', $userId)
            ->first();
        $user = $activation?->user;

        if (
            $activation === null
            || ! $activation->isUsable()
            || $user === null
            || ! $user->hasRole('siswa')
            || $user->is_active
            || $user->activated_at !== null
        ) {
            return null;
        }

        return $activation;
    }

    public function activateVerifiedToken(int $userId, int $activationId, string $password): bool
    {
        return DB::transaction(function () use ($userId, $activationId, $password): bool {
            $user = User::query()->whereKey($userId)->lockForUpdate()->first();

            if (
                $user === null
                || ! $user->hasRole('siswa')
                || $user->is_active
                || $user->activated_at !== null
            ) {
                return false;
            }

            $activation = AccountActivationToken::query()
                ->whereKey($activationId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($activation === null || ! $activation->isUsable()) {
                return false;
            }

            $user->forceFill([
                'password' => Hash::make($password),
                'is_active' => true,
                'activated_at' => now(),
            ])->save();

            $activation->forceFill(['used_at' => now()])->save();

            return true;
        });
    }

    /**
     * @return array{token: string, expires_at: Carbon}
     */
    private function issueForLockedUser(User $user): array
    {
        if (! $user->hasRole('siswa') || $user->is_active || $user->activated_at !== null) {
            throw new DomainException('Token aktivasi hanya dapat dibuat untuk akun siswa yang belum aktif.');
        }

        AccountActivationToken::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $rawToken = bin2hex(random_bytes(32));
        $expiresAt = now()->addHours(24);

        AccountActivationToken::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => $expiresAt,
        ]);

        return ['token' => $rawToken, 'expires_at' => $expiresAt];
    }
}
