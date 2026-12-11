<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereRaw('LOWER(email) != ?', ['superadmin@gmail.com'])
            ->update([
                'password' => Hash::make('parpora'),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Tidak mengembalikan password lama demi keamanan
    }
};
