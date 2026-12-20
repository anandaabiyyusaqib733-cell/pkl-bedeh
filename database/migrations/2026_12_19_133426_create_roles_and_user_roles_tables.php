<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->string('name', 50)->primary();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 50);
            $table->foreign('role')->references('name')->on('roles')->cascadeOnDelete();
            $table->unique(['user_id', 'role']);
            $table->index(['role', 'user_id']);
        });

        $legacyRoles = DB::table('users')
            ->whereNotNull('role')
            ->distinct()
            ->pluck('role')
            ->all();
        $roles = array_values(array_unique([...['admin', 'wali_kelas', 'siswa'], ...$legacyRoles]));

        DB::table('roles')->insertOrIgnore(array_map(
            static fn (string $role): array => ['name' => $role],
            $roles,
        ));

        DB::table('user_roles')->insertUsing(
            ['user_id', 'role'],
            DB::table('users')
                ->whereNotNull('role')
                ->select('id', 'role'),
        );
    }

    public function down(): void
    {
        $hasMultipleRoles = DB::table('user_roles')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasMultipleRoles) {
            throw new LogicException('Cannot roll back user roles while users have multiple roles.');
        }

        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
    }
};
