<?php

namespace App\Modules\Authorization\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminUserController
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-users');

        $users = User::query()->withAnyRole('admin', 'wali_kelas')->latest('id');

        if (Schema::hasTable('user_roles')) {
            $users->with('roles');
        }

        return view('auth.admin-users', [
            'users' => $users->paginate(25)->withQueryString(),
        ]);
    }
}
