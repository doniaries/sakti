<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (Schema::hasColumn('users', 'status_kepegawaian')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('status_kepegawaian', 30)->nullable()->change();
            });
        }

        DB::table('users')
            ->where('email', 'superadmin@gmail.com')
            ->update([
                'bidang_id' => null,
                'jabatan_id' => null,
                'jadwal_kerja_id' => null,
                'atasan_id' => null,
                'status_kepegawaian' => null,
                'wfh_group' => null,
                'jf_id' => null,
            ]);
    }

    public function down(): void
    {
        // Tidak ada rollback untuk pembebasan akun sistem superadmin@gmail.com
    }
};
