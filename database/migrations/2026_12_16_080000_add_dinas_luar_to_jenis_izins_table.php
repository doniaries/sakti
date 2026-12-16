<?php

use App\Models\JenisIzin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jenis_izins MODIFY COLUMN kategori ENUM('izin', 'sakit', 'cuti', 'wfh', 'dinas_luar') NOT NULL DEFAULT 'izin'");
        }

        JenisIzin::firstOrCreate(
            ['kode' => 'dinas_luar'],
            [
                'nama' => 'Dinas Luar',
                'kategori' => 'dinas_luar',
                'kuota_hari' => null,
                'butuh_lampiran' => true,
                'aktif' => true,
                'keterangan' => 'Perjalanan dinas luar / penugasan resmi di luar kantor (wajib melampirkan Surat Tugas / Undangan).',
            ]
        );
    }

    public function down(): void
    {
        JenisIzin::where('kode', 'dinas_luar')->delete();

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jenis_izins MODIFY COLUMN kategori ENUM('izin', 'sakit', 'cuti', 'wfh') NOT NULL DEFAULT 'izin'");
        }
    }
};
