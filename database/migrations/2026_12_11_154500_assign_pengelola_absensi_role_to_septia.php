<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::firstOrCreate([
            'name' => 'pengelola_absensi',
            'guard_name' => 'web',
        ]);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', ['septiaiyha@gmail.com'])
            ->first();

        if ($user && ! $user->hasRole('pengelola_absensi')) {
            $user->assignRole($role);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', ['septiaiyha@gmail.com'])
            ->first();

        if ($user && $user->hasRole('pengelola_absensi')) {
            $user->removeRole('pengelola_absensi');
        }
    }
};
