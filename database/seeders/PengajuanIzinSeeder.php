<?php

namespace Database\Seeders;

use App\Models\JenisIzin;
use App\Models\PengajuanIzin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PengajuanIzinSeeder extends Seeder
{
    /**
     * Seed data Pengajuan Izin / Sakit / Cuti yang sinkron dengan AbsensiHarian
     * dan otomatis memicu notifikasi realtime melalui PengajuanIzinObserver.
     */
    public function run(): void
    {
        $izinPribadi = JenisIzin::where('kategori', 'izin')->first() ?? JenisIzin::first();
        $izinSakit = JenisIzin::where('kategori', 'sakit')->first() ?? $izinPribadi;
        $izinCuti = JenisIzin::where('kategori', 'cuti')->first() ?? $izinPribadi;
        $izinCutiPenting = JenisIzin::where('kode', 'cuti_alasan_penting')->first() ?? $izinCuti;

        if (! $izinPribadi) {
            $this->command?->warn('JenisIzin belum tersedia. Jalankan JenisIzinSeeder terlebih dahulu.');
            return;
        }

        $approver = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'admin', 'admin_kepegawaian']))
            ->where('aktif', true)
            ->first() ?? User::query()->first();

        $doni = User::where('email', 'doniaries@gmail.com')->first();
        $pegawaiLain = User::where('aktif', true)
            ->whereNotIn('email', ['superadmin@gmail.com', 'doniaries@gmail.com'])
            ->whereHas('roles', fn ($q) => $q->where('name', 'pegawai'))
            ->limit(8)
            ->get();

        // Cari hari kerja terdekat untuk tanggal simulasi yang konsisten
        $weekdayKemarin = Carbon::today()->subDay();
        while ($weekdayKemarin->isWeekend()) {
            $weekdayKemarin->subDay();
        }

        $weekdayBesok = Carbon::today()->addDay();
        while ($weekdayBesok->isWeekend()) {
            $weekdayBesok->addDay();
        }

        $scenarios = [];

        if ($doni) {
            // 1. Pengajuan Cuti Alasan Penting menunggu persetujuan -> notif ke super_admin, admin, kepegawaian, & atasan
            $scenarios[] = [
                'user_id' => $doni->id,
                'jenis_izin_id' => $izinCutiPenting->id,
                'tanggal_mulai' => $weekdayBesok->format('Y-m-d'),
                'tanggal_selesai' => $weekdayBesok->format('Y-m-d'),
                'alasan' => 'Menghadiri agenda keluarga penting.',
                'target_status' => 'menunggu',
                'disetujui_oleh' => null,
                'catatan_atasan' => null,
            ];

            // 2. Pengajuan Izin Pribadi disetujui -> sinkron ke AbsensiHarian + notif ke doniaries@gmail.com
            $scenarios[] = [
                'user_id' => $doni->id,
                'jenis_izin_id' => $izinPribadi->id,
                'tanggal_mulai' => $weekdayKemarin->format('Y-m-d'),
                'tanggal_selesai' => $weekdayKemarin->format('Y-m-d'),
                'alasan' => 'Keperluan urusan keluarga yang mendesak.',
                'target_status' => 'disetujui',
                'disetujui_oleh' => $doni->atasan_id ?? $approver?->id,
                'catatan_atasan' => 'Disetujui, harap tetap memantau pekerjaan bidang.',
            ];
        }

        if ($pegawaiLain->isNotEmpty()) {
            $p1 = $pegawaiLain->get(0);
            if ($p1) {
                $scenarios[] = [
                    'user_id' => $p1->id,
                    'jenis_izin_id' => $izinSakit->id,
                    'tanggal_mulai' => Carbon::today()->isWeekday() ? Carbon::today()->format('Y-m-d') : $weekdayKemarin->format('Y-m-d'),
                    'tanggal_selesai' => Carbon::today()->isWeekday() ? Carbon::today()->format('Y-m-d') : $weekdayKemarin->format('Y-m-d'),
                    'alasan' => 'Demam dan istirahat sesuai surat keterangan dokter.',
                    'target_status' => 'menunggu',
                    'disetujui_oleh' => null,
                    'catatan_atasan' => null,
                ];
            }

            $p2 = $pegawaiLain->get(1);
            if ($p2) {
                $scenarios[] = [
                    'user_id' => $p2->id,
                    'jenis_izin_id' => $izinCuti->id,
                    'tanggal_mulai' => $weekdayBesok->format('Y-m-d'),
                    'tanggal_selesai' => $weekdayBesok->copy()->addDay()->isWeekday()
                        ? $weekdayBesok->copy()->addDay()->format('Y-m-d')
                        : $weekdayBesok->format('Y-m-d'),
                    'alasan' => 'Pengambilan hak cuti tahunan.',
                    'target_status' => 'menunggu',
                    'disetujui_oleh' => null,
                    'catatan_atasan' => null,
                ];
            }

            $p3 = $pegawaiLain->get(2);
            if ($p3) {
                $scenarios[] = [
                    'user_id' => $p3->id,
                    'jenis_izin_id' => $izinPribadi->id,
                    'tanggal_mulai' => $weekdayKemarin->format('Y-m-d'),
                    'tanggal_selesai' => $weekdayKemarin->format('Y-m-d'),
                    'alasan' => 'Izin keperluan pribadi mendadak.',
                    'target_status' => 'ditolak',
                    'disetujui_oleh' => $p3->atasan_id ?? $approver?->id,
                    'catatan_atasan' => 'Mohon jadwalkan ulang karena ada agenda pelayanan prioritas.',
                ];
            }

            $hariIni = now();
            $weekdayPlus2 = $hariIni->copy()->addWeekdays(2);
            $weekdayPlus3 = $hariIni->copy()->addWeekdays(3);
            $weekdayPlus4 = $hariIni->copy()->addWeekdays(4);
            $weekdayPlus6 = $hariIni->copy()->addWeekdays(6);
            $weekdayPlus8 = $hariIni->copy()->addWeekdays(8);
            $weekdayMinus2 = $hariIni->copy()->subWeekdays(2);
            $weekdayMinus4 = $hariIni->copy()->subWeekdays(4);

            // Simulasi Cuti & Izin tambahan untuk berbagai pegawai dan status
            $extraConfigs = [
                ['idx' => 3, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus2, 'selesai' => $weekdayPlus3, 'alasan' => 'Cuti tahunan mengurus keperluan keluarga di Padang.', 'status' => 'menunggu_pertimbangan_atasan', 'catatan' => null],
                ['idx' => 4, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus4, 'selesai' => $weekdayPlus6, 'alasan' => 'Cuti tahunan mendampingi orang tua kontrol kesehatan.', 'status' => 'menunggu_keputusan_pybmc', 'catatan' => 'Pertimbangan atasan: disetujui untuk diteruskan ke PYBMC.'],
                ['idx' => 5, 'jenis' => $izinCutiPenting, 'mulai' => $weekdayPlus2, 'selesai' => $weekdayPlus4, 'alasan' => 'Cuti alasan penting acara pernikahan adik kandung.', 'status' => 'dikembalikan', 'catatan' => 'Mohon lampirkan surat undangan atau keterangan resmi keluarga.'],
                ['idx' => 6, 'jenis' => $izinSakit, 'mulai' => $weekdayMinus2, 'selesai' => $weekdayMinus2, 'alasan' => 'Sakit demam tinggi dan butuh istirahat.', 'status' => 'disetujui', 'catatan' => 'Surat keterangan dokter sudah diterima.'],
                ['idx' => 7, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus6, 'selesai' => $weekdayPlus8, 'alasan' => 'Cuti tahunan perjalanan keluarga.', 'status' => 'tidak_disetujui', 'catatan' => 'Tidak disetujui karena bertepatan dengan jadwal evaluasi triwulan.'],
                ['idx' => 0, 'jenis' => $izinCutiPenting, 'mulai' => $weekdayPlus6, 'selesai' => $weekdayPlus6, 'alasan' => 'Cuti alasan penting menghadiri wisuda keluarga.', 'status' => 'menunggu_pertimbangan_atasan', 'catatan' => null],
                ['idx' => 1, 'jenis' => $izinPribadi, 'mulai' => $weekdayMinus4, 'selesai' => $weekdayMinus4, 'alasan' => 'Izin mengurus perpanjangan SIM dan administrasi bank.', 'status' => 'disetujui', 'catatan' => 'Disetujui atasan langsung.'],
                ['idx' => 2, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus3, 'selesai' => $weekdayPlus4, 'alasan' => 'Cuti tahunan keperluan keluarga.', 'status' => 'menunggu_keputusan_pybmc', 'catatan' => 'Atasan langsung menyetujui, menunggu keputusan Kepala Dinas.'],
            ];

            foreach ($extraConfigs as $cfg) {
                $pegawai = $pegawaiLain->get($cfg['idx']);
                if ($pegawai && $cfg['jenis']) {
                    $scenarios[] = [
                        'user_id' => $pegawai->id,
                        'jenis_izin_id' => $cfg['jenis']->id,
                        'tanggal_mulai' => $cfg['mulai']->format('Y-m-d'),
                        'tanggal_selesai' => $cfg['selesai']->format('Y-m-d'),
                        'alasan' => $cfg['alasan'],
                        'target_status' => $cfg['status'],
                        'disetujui_oleh' => $pegawai->atasan_id ?? $approver?->id,
                        'catatan_atasan' => $cfg['catatan'],
                    ];
                }
            }

            $weekdayPlus2 = $hariIni->copy()->addWeekdays(2);
            $weekdayPlus3 = $hariIni->copy()->addWeekdays(3);
            $weekdayPlus4 = $hariIni->copy()->addWeekdays(4);
            $weekdayPlus6 = $hariIni->copy()->addWeekdays(6);
            $weekdayPlus8 = $hariIni->copy()->addWeekdays(8);
            $weekdayMinus2 = $hariIni->copy()->subWeekdays(2);
            $weekdayMinus4 = $hariIni->copy()->subWeekdays(4);

            // Simulasi Cuti & Izin tambahan untuk berbagai pegawai dan status
            $extraConfigs = [
                ['idx' => 3, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus2, 'selesai' => $weekdayPlus3, 'alasan' => 'Cuti tahunan mengurus keperluan keluarga di Padang.', 'status' => 'menunggu_pertimbangan_atasan', 'catatan' => null],
                ['idx' => 4, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus4, 'selesai' => $weekdayPlus6, 'alasan' => 'Cuti tahunan mendampingi orang tua kontrol kesehatan.', 'status' => 'menunggu_keputusan_pybmc', 'catatan' => 'Pertimbangan atasan: disetujui untuk diteruskan ke PYBMC.'],
                ['idx' => 5, 'jenis' => $izinCutiPenting, 'mulai' => $weekdayPlus2, 'selesai' => $weekdayPlus4, 'alasan' => 'Cuti alasan penting acara pernikahan adik kandung.', 'status' => 'dikembalikan', 'catatan' => 'Mohon lampirkan surat undangan atau keterangan resmi keluarga.'],
                ['idx' => 6, 'jenis' => $izinSakit, 'mulai' => $weekdayMinus2, 'selesai' => $weekdayMinus2, 'alasan' => 'Sakit demam tinggi dan butuh istirahat.', 'status' => 'disetujui', 'catatan' => 'Surat keterangan dokter sudah diterima.'],
                ['idx' => 7, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus6, 'selesai' => $weekdayPlus8, 'alasan' => 'Cuti tahunan perjalanan keluarga.', 'status' => 'tidak_disetujui', 'catatan' => 'Tidak disetujui karena bertepatan dengan jadwal evaluasi triwulan.'],
                ['idx' => 0, 'jenis' => $izinCutiPenting, 'mulai' => $weekdayPlus6, 'selesai' => $weekdayPlus6, 'alasan' => 'Cuti alasan penting menghadiri wisuda keluarga.', 'status' => 'menunggu_pertimbangan_atasan', 'catatan' => null],
                ['idx' => 1, 'jenis' => $izinPribadi, 'mulai' => $weekdayMinus4, 'selesai' => $weekdayMinus4, 'alasan' => 'Izin mengurus perpanjangan SIM dan administrasi bank.', 'status' => 'disetujui', 'catatan' => 'Disetujui atasan langsung.'],
                ['idx' => 2, 'jenis' => $izinCuti, 'mulai' => $weekdayPlus3, 'selesai' => $weekdayPlus4, 'alasan' => 'Cuti tahunan keperluan keluarga.', 'status' => 'menunggu_keputusan_pybmc', 'catatan' => 'Atasan langsung menyetujui, menunggu keputusan Kepala Dinas.'],
            ];

            foreach ($extraConfigs as $cfg) {
                $pegawai = $pegawaiLain->get($cfg['idx']);
                if ($pegawai && $cfg['jenis']) {
                    $scenarios[] = [
                        'user_id' => $pegawai->id,
                        'jenis_izin_id' => $cfg['jenis']->id,
                        'tanggal_mulai' => $cfg['mulai']->format('Y-m-d'),
                        'tanggal_selesai' => $cfg['selesai']->format('Y-m-d'),
                        'alasan' => $cfg['alasan'],
                        'target_status' => $cfg['status'],
                        'disetujui_oleh' => $pegawai->atasan_id ?? $approver?->id,
                        'catatan_atasan' => $cfg['catatan'],
                    ];
                }
            }
        }

        $createdCount = 0;

        foreach ($scenarios as $data) {
            $exists = PengajuanIzin::where('user_id', $data['user_id'])
                ->where('jenis_izin_id', $data['jenis_izin_id'])
                ->whereDate('tanggal_mulai', $data['tanggal_mulai'])
                ->exists();

            if ($exists) {
                continue;
            }

            // Buat dengan status 'menunggu' agar Observer::created mengirim notifikasi pengajuan baru
            $izin = PengajuanIzin::create([
                'user_id' => $data['user_id'],
                'jenis_izin_id' => $data['jenis_izin_id'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'alasan' => $data['alasan'],
                'status' => 'menunggu',
            ]);

            // Jika target status disetujui/ditolak, update agar Observer::updated & sinkronisasi AbsensiHarian berjalan
            if ($data['target_status'] !== 'menunggu') {
                $izin->update([
                    'status' => $data['target_status'],
                    'disetujui_oleh' => $data['disetujui_oleh'],
                    'catatan_atasan' => $data['catatan_atasan'],
                ]);
            }

            $createdCount++;
        }

        $this->command?->info("Seeder Pengajuan Izin selesai: {$createdCount} pengajuan baru dibuat, tersinkron ke AbsensiHarian & notifikasi.");
    }
}

