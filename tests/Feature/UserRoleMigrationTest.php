<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserRoleMigrationTest extends TestCase
{
    public function test_additive_migration_copies_existing_roles_and_preserves_user_data(): void
    {
        $originalConnection = DB::getDefaultConnection();
        $connectionName = 'user_role_migration_test';
        $connection = config('database.connections.sqlite');
        $connection['database'] = ':memory:';
        $connection['foreign_key_constraints'] = true;

        config([
            'database.connections.'.$connectionName => $connection,
            'database.default' => $connectionName,
        ]);
        DB::setDefaultConnection($connectionName);
        DB::purge($connectionName);

        try {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('username')->nullable();
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->string('role', 20)->default('siswa');
            });

            DB::table('users')->insert([
                ['name' => 'Legacy Admin', 'username' => 'admin', 'email' => null, 'password' => 'hash-a', 'role' => 'admin'],
                ['name' => 'Legacy Student', 'username' => null, 'email' => null, 'password' => null, 'role' => 'siswa'],
            ]);

            $migrationFiles = glob(database_path('migrations/*_create_roles_and_user_roles_tables.php'));
            $this->assertCount(1, $migrationFiles);
            $migration = require $migrationFiles[0];
            $migration->up();

            $this->assertSame(2, DB::table('users')->count());
            $this->assertSame(['admin', 'siswa'], DB::table('user_roles')->orderBy('role')->pluck('role')->all());
            $this->assertSame(['admin', 'siswa', 'wali_kelas'], DB::table('roles')->orderBy('name')->pluck('name')->all());
            $this->assertSame('hash-a', DB::table('users')->where('username', 'admin')->value('password'));
            $this->assertSame('Legacy Student', DB::table('users')->where('role', 'siswa')->value('name'));
            $this->assertTrue(Schema::hasColumn('users', 'role'));

            DB::table('user_roles')->insert([
                'user_id' => DB::table('users')->where('username', 'admin')->value('id'),
                'role' => 'wali_kelas',
            ]);

            $rollbackBlocked = false;
            try {
                $migration->down();
            } catch (\LogicException) {
                $rollbackBlocked = true;
            }

            $this->assertTrue($rollbackBlocked);
            $this->assertTrue(Schema::hasTable('user_roles'));
            $this->assertSame(3, DB::table('user_roles')->count());
        } finally {
            DB::purge($connectionName);
            config(['database.default' => $originalConnection]);
            DB::setDefaultConnection($originalConnection);
        }
    }
}
