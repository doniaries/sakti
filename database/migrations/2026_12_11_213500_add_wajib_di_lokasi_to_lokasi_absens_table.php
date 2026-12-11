<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lokasi_absens')) {
            return;
        }

        Schema::table('lokasi_absens', function (Blueprint $table): void {
            if (! Schema::hasColumn('lokasi_absens', 'wajib_di_lokasi')) {
                $table->boolean('wajib_di_lokasi')->default(false)->after('jam_selesai');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lokasi_absens') || ! Schema::hasColumn('lokasi_absens', 'wajib_di_lokasi')) {
            return;
        }

        Schema::table('lokasi_absens', function (Blueprint $table): void {
            $table->dropColumn('wajib_di_lokasi');
        });
    }
};
