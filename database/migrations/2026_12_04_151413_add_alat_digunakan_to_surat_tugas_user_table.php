<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_tugas_user', function (Blueprint $table): void {
            $table->string('alat_digunakan')->nullable()->after('peran_tugas');
        });
    }

    public function down(): void
    {
        Schema::table('surat_tugas_user', function (Blueprint $table): void {
            $table->dropColumn('alat_digunakan');
        });
    }
};
