<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_kegiatans', function (Blueprint $table) {
            if (! Schema::hasColumn('agenda_kegiatans', 'nomor_surat')) {
                $table->string('nomor_surat')->nullable()->after('asal_undangan');
            }
            if (! Schema::hasColumn('agenda_kegiatans', 'tanggal_surat')) {
                $table->date('tanggal_surat')->nullable()->after('nomor_surat');
            }
            if (! Schema::hasColumn('agenda_kegiatans', 'sifat_surat')) {
                $table->string('sifat_surat', 30)->nullable()->default('Biasa')->after('tanggal_surat');
            }
            if (! Schema::hasColumn('agenda_kegiatans', 'tanggal_selesai')) {
                $table->date('tanggal_selesai')->nullable()->after('tanggal');
            }
            if (! Schema::hasColumn('agenda_kegiatans', 'sampai_selesai')) {
                $table->boolean('sampai_selesai')->default(false)->after('jam_selesai');
            }
            if (! Schema::hasColumn('agenda_kegiatans', 'unsur_peserta')) {
                $table->text('unsur_peserta')->nullable()->after('tempat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('agenda_kegiatans', function (Blueprint $table) {
            $cols = array_filter([
                'nomor_surat',
                'tanggal_surat',
                'sifat_surat',
                'tanggal_selesai',
                'sampai_selesai',
                'unsur_peserta',
            ], fn (string $col) => Schema::hasColumn('agenda_kegiatans', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
