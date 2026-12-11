<?php

use App\Models\AbsensiHarian;
use App\Models\JadwalKerja;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $jadwalTable = (new JadwalKerja())->getTable();
        $absensiTable = (new AbsensiHarian())->getTable();

        DB::table($jadwalTable)
            ->where(function ($q): void {
                $q->whereNull('toleransi_terlambat_menit')
                    ->orWhere('toleransi_terlambat_menit', '<', 2);
            })
            ->update([
                'toleransi_terlambat_menit' => 2,
                'updated_at' => now(),
            ]);

        $jadwal = JadwalKerja::getDefault();
        $toleransi = (int) ($jadwal?->toleransi_terlambat_menit ?? 2);
        $jamSeninKamis = substr((string) ($jadwal?->jam_masuk_senin_kamis ?? '07:30:00'), 0, 5);
        $jamJumat = substr((string) ($jadwal?->jam_masuk_jumat ?? '07:30:00'), 0, 5);

        $batasSeninKamis = Carbon::createFromFormat('H:i', $jamSeninKamis)->addMinutes($toleransi)->endOfMinute()->format('H:i:s');
        $batasJumat = Carbon::createFromFormat('H:i', $jamJumat)->addMinutes($toleransi)->endOfMinute()->format('H:i:s');

        DB::table($absensiTable)
            ->where('status', 'terlambat')
            ->whereNotNull('jam_masuk')
            ->where(function ($q) use ($batasSeninKamis, $batasJumat): void {
                $q->where(function ($sub) use ($batasSeninKamis): void {
                    $sub->whereRaw('DAYOFWEEK(tanggal) != 6')
                        ->where('jam_masuk', '<=', $batasSeninKamis);
                })->orWhere(function ($sub) use ($batasJumat): void {
                    $sub->whereRaw('DAYOFWEEK(tanggal) = 6')
                        ->where('jam_masuk', '<=', $batasJumat);
                });
            })
            ->update([
                'status' => 'hadir',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Tidak mengembalikan status hadir ke terlambat
    }
};
