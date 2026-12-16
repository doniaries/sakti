<?php

namespace App\Services;

use App\Models\KasusDisiplin;
use App\Models\KonsultasiPengaduan;
use App\Models\LaporanTriwulanDisiplin;
use App\Models\PembinaanKegiatan;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class LaporanTriwulanService
{
    public function susunAtauPerbarui(int $tahun, int $triwulan, User $aktor): LaporanTriwulanDisiplin
    {
        $bulanAwal = (($triwulan - 1) * 3) + 1;
        $mulai = Carbon::create($tahun, $bulanAwal, 1)->startOfMonth();
        $selesai = $mulai->copy()->addMonths(2)->endOfMonth();

        $kegiatans = PembinaanKegiatan::query()
            ->withCount('pesertas')
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->get();

        $kasusAll = KasusDisiplin::query()
            ->whereBetween('tanggal_dugaan_diketahui', [$mulai->toDateString(), $selesai->toDateString()])
            ->get();

        $kasusPns = $kasusAll->where('jenis_asn', 'pns');
        $kasusPppk = $kasusAll->whereIn('jenis_asn', ['pppk', 'pppk_paruh_waktu']);

        $konsultasis = KonsultasiPengaduan::query()
            ->whereBetween('created_at', [$mulai->copy()->startOfDay(), $selesai->copy()->endOfDay()])
            ->get();

        $ringkasan = [
            'periode' => "Triwulan {$triwulan} Tahun {$tahun}",
            'kegiatan_pembekalan' => [
                'jumlah_kegiatan' => $kegiatans->count(),
                'kegiatan_selesai' => $kegiatans->where('status', 'selesai')->count(),
                'total_peserta' => $kegiatans->sum('pesertas_count'),
            ],
            'pns' => [
                'total_kasus' => $kasusPns->count(),
                'pembinaan_awal' => $kasusPns->whereIn('status_alur', ['deteksi', 'klarifikasi', 'pembinaan_lisan', 'teguran_tertulis_atasan', 'selesai_pembinaan'])->count(),
                'proses_formal' => $kasusPns->whereIn('status_alur', ['panggilan_pemeriksaan', 'pemeriksaan_bap', 'lhp', 'keputusan_hukuman', 'penyampaian_keputusan', 'upaya_administratif'])->count(),
                'pemulihan' => $kasusPns->where('status_alur', 'pemulihan')->count(),
            ],
            'pppk' => [
                'total_kasus' => $kasusPppk->count(),
                'pembinaan_awal' => $kasusPppk->whereIn('status_alur', ['deteksi', 'klarifikasi', 'pembinaan_lisan', 'teguran_tertulis_atasan', 'selesai_pembinaan'])->count(),
                'proses_formal' => $kasusPppk->whereIn('status_alur', ['panggilan_pemeriksaan', 'pemeriksaan_bap', 'lhp', 'keputusan_hukuman', 'penyampaian_keputusan', 'upaya_administratif'])->count(),
                'pemulihan' => $kasusPppk->where('status_alur', 'pemulihan')->count(),
            ],
            'konsultasi_pengaduan' => [
                'total_tiket' => $konsultasis->count(),
                'selesai' => $konsultasis->where('status', 'selesai')->count(),
                'proses' => $konsultasis->whereIn('status', ['masuk', 'ditelaah', 'ditindaklanjuti'])->count(),
            ],
        ];

        $laporan = LaporanTriwulanDisiplin::updateOrCreate(
            ['tahun' => $tahun, 'triwulan' => $triwulan],
            [
                'periode_mulai' => $mulai->toDateString(),
                'periode_selesai' => $selesai->toDateString(),
                'ringkasan_data' => $ringkasan,
                'created_by' => $aktor->id,
            ]
        );

        $this->generateFiles($laporan);

        return $laporan->fresh();
    }

    public function generateFiles(LaporanTriwulanDisiplin $laporan): void
    {
        $pengaturan = PengaturanAplikasi::getPengaturan();
        $kasusList = KasusDisiplin::query()
            ->with(['pegawai:id,name,nip,status_kepegawaian', 'bidang:id,nama'])
            ->whereBetween('tanggal_dugaan_diketahui', [$laporan->periode_mulai->toDateString(), $laporan->periode_selesai->toDateString()])
            ->orderBy('jenis_asn')
            ->get();

        $kegiatans = PembinaanKegiatan::query()
            ->with(['pembina:id,name', 'bidang:id,nama'])
            ->withCount('pesertas')
            ->whereBetween('tanggal', [$laporan->periode_mulai->toDateString(), $laporan->periode_selesai->toDateString()])
            ->get();

        $pdf = Pdf::loadView('pdf.disiplin-laporan-triwulan', [
            'laporan' => $laporan,
            'pengaturan' => $pengaturan,
            'kasusList' => $kasusList,
            'kegiatans' => $kegiatans,
        ])->setPaper('a4', 'portrait');

        $pdfPath = sprintf('disiplin/laporan/triwulan-%d-T%d.pdf', $laporan->tahun, $laporan->triwulan);
        Storage::disk('public')->put($pdfPath, $pdf->output());

        // SpreadsheetML (.xls) agar langsung terbuka rapi di Excel tanpa library tambahan
        $excelPath = sprintf('disiplin/laporan/triwulan-%d-T%d.xls', $laporan->tahun, $laporan->triwulan);
        $xml = view('pdf.disiplin-laporan-triwulan-excel', [
            'laporan' => $laporan,
            'kasusList' => $kasusList,
            'kegiatans' => $kegiatans,
        ])->render();
        Storage::disk('public')->put($excelPath, $xml);

        $laporan->forceFill([
            'file_pdf' => $pdfPath,
            'file_excel' => $excelPath,
        ])->saveQuietly();
    }
}
