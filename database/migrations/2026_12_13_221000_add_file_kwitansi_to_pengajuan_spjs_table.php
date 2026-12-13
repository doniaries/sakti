<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengajuan_spjs') || Schema::hasColumn('pengajuan_spjs', 'file_kwitansi')) {
            return;
        }

        Schema::table('pengajuan_spjs', function (Blueprint $table): void {
            $table->string('file_kwitansi')->nullable()->after('file_nota_penjual');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pengajuan_spjs') || ! Schema::hasColumn('pengajuan_spjs', 'file_kwitansi')) {
            return;
        }

        Schema::table('pengajuan_spjs', function (Blueprint $table): void {
            $table->dropColumn('file_kwitansi');
        });
    }
};
