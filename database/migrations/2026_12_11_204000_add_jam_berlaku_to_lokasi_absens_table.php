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
            if (! Schema::hasColumn('lokasi_absens', 'jam_mulai')) {
                $table->time('jam_mulai')->nullable()->after('tanggal_selesai');
            }

            if (! Schema::hasColumn('lokasi_absens', 'jam_selesai')) {
                $table->time('jam_selesai')->nullable()->after('jam_mulai');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lokasi_absens')) {
            return;
        }

        Schema::table('lokasi_absens', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['jam_mulai', 'jam_selesai'],
                fn (string $column): bool => Schema::hasColumn('lokasi_absens', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
