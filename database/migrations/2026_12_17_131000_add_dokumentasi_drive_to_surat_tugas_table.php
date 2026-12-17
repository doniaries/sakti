<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_tugas', function (Blueprint $table): void {
            if (! Schema::hasColumn('surat_tugas', 'dokumentasi_drive')) {
                $table->json('dokumentasi_drive')->nullable()->after('file_tte');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_tugas', function (Blueprint $table): void {
            if (Schema::hasColumn('surat_tugas', 'dokumentasi_drive')) {
                $table->dropColumn('dokumentasi_drive');
            }
        });
    }
};
