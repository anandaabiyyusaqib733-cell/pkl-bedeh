<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Auth\Models\AccountActivationToken;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

#[Fillable(['name', 'username', 'email', 'nis', 'nip', 'password', 'role', 'is_active', 'activated_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if (Schema::hasTable('user_roles') && filled($user->role)) {
                $user->assignRole($user->role);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'activated_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isRole(string $role): bool
    {
        return $this->hasRole($role);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role', 'id', 'name')
            ->orderBy('roles.name');
    }

    public function hasRole(string $role): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->getRelation('roles')->contains('name', $role);
        }

        if (! Schema::hasTable('user_roles')) {
            return $this->role === $role;
        }

        return $this->roles()->where('roles.name', $role)->exists();
    }

    public function hasAnyRole(string ...$roles): bool
    {
        if ($roles === []) {
            return false;
        }

        if ($this->relationLoaded('roles')) {
            return $this->getRelation('roles')->contains(
                fn (Role $role): bool => in_array($role->name, $roles, true),
            );
        }

        if (! Schema::hasTable('user_roles')) {
            return in_array($this->role, $roles, true);
        }

        return $this->roles()->whereIn('roles.name', $roles)->exists();
    }

    public function assignRole(string $role): static
    {
        if (! in_array($role, Role::SUPPORTED, true)) {
            throw new InvalidArgumentException('Unsupported role: '.$role);
        }

        if (! Schema::hasTable('user_roles') || ! Role::query()->whereKey($role)->exists()) {
            throw new RuntimeException('The user role tables have not been initialized.');
        }

        DB::table('user_roles')->insertOrIgnore([
            'user_id' => $this->getKey(),
            'role' => $role,
        ]);

        $this->unsetRelation('roles');

        return $this;
    }

    public function removeRole(string $role): bool
    {
        if (! Schema::hasTable('user_roles')) {
            throw new RuntimeException('The user role tables have not been initialized.');
        }

        return DB::transaction(function () use ($role): bool {
            $user = static::query()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $currentRoles = DB::table('user_roles')
                ->where('user_id', $user->getKey())
                ->orderBy('role')
                ->pluck('role');

            if (! $currentRoles->contains($role)) {
                return false;
            }

            if ($currentRoles->count() === 1) {
                throw new LogicException('A user must retain at least one role.');
            }

            DB::table('user_roles')
                ->where('user_id', $user->getKey())
                ->where('role', $role)
                ->delete();

            if ($user->role === $role) {
                $remainingRole = DB::table('user_roles')
                    ->where('user_id', $user->getKey())
                    ->orderBy('role')
                    ->value('role');

                $user->forceFill(['role' => $remainingRole])->saveQuietly();
                $this->setAttribute('role', $remainingRole);
            }

            $this->unsetRelation('roles');

            return true;
        });
    }

    public function roleNames(): Collection
    {
        if (! Schema::hasTable('user_roles')) {
            return collect(filled($this->role) ? [$this->role] : []);
        }

        return $this->roles->pluck('name');
    }

    public function scopeWithRole(Builder $query, string $role): Builder
    {
        return $query->withAnyRole($role);
    }

    public function scopeWithAnyRole(Builder $query, string ...$roles): Builder
    {
        if (! Schema::hasTable('user_roles')) {
            return $query->whereIn('role', $roles);
        }

        return $query->whereHas(
            'roles',
            fn (Builder $roleQuery): Builder => $roleQuery->whereIn('roles.name', $roles),
        );
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function homeroomClass(): HasOne
    {
        return $this->hasOne(SchoolClass::class, 'wali_user_id');
    }

    public function accountActivationTokens(): HasMany
    {
        return $this->hasMany(AccountActivationToken::class);
    }
}
