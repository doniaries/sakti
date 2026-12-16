<?php

namespace App\Services;

use App\Models\KasusDisiplin;
use App\Models\KasusDisiplinDokumen;
use App\Models\PengaturanAplikasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DisiplinPdfService
{
    /**
     * Generate PDF resmi otomatis untuk dokumen disiplin & simpan path-nya.
     */
    public function generateAndAttach(KasusDisiplin $kasus, KasusDisiplinDokumen $dokumen): string
    {
        $kasus->loadMissing(['pegawai.jabatan', 'pegawai.bidang', 'atasanLangsung.jabatan', 'pejabatPemeriksa.jabatan', 'pejabatPenghukum.jabatan', 'bidang', 'temuans']);
        $pengaturan = PengaturanAplikasi::getPengaturan();

        $judulMap = [
            'ba_pembinaan' => 'BERITA ACARA PEMBINAAN',
            'teguran_tertulis' => 'SURAT TEGURAN TERTULIS ATASAN LANGSUNG',
            'pernyataan_kesanggupan' => 'SURAT PERNYATAAN KESANGGUPAN',
            'surat_panggilan_1' => 'SURAT PANGGILAN PEMERIKSAAN I',
            'surat_panggilan_2' => 'SURAT PANGGILAN PEMERIKSAAN II',
            'bap_pemeriksaan' => 'BERITA ACARA PEMERIKSAAN (BAP)',
            'lhp' => 'LAPORAN HASIL PEMERIKSAAN (LHP)',
            'keputusan_hukuman' => 'KEPUTUSAN HUKUMAN DISIPLIN',
            'ba_penyampaian_sk' => 'BERITA ACARA PENYAMPAIAN KEPUTUSAN',
            'nota_laporan_kadis' => 'NOTA LAPORAN ATASAN LANGSUNG KEPADA KEPALA DINAS',
            'catatan_arahan_lisan' => 'CATATAN DINAS ARAHAN LISAN PIMPINAN',
        ];

        $pdf = Pdf::loadView('pdf.disiplin-dokumen', [
            'kasus' => $kasus,
            'dokumen' => $dokumen,
            'judul' => $judulMap[$dokumen->jenis_dokumen] ?? strtoupper(str_replace('_', ' ', $dokumen->jenis_dokumen)),
            'pengaturan' => $pengaturan,
            'isPppk' => $kasus->isPppk(),
        ])->setPaper('a4', 'portrait');

        $relativePath = sprintf('disiplin/%d/%s-%d.pdf', $kasus->id, $dokumen->jenis_dokumen, $dokumen->id);
        Storage::disk('public')->put($relativePath, $pdf->output());

        $dokumen->forceFill(['file_pdf' => $relativePath])->saveQuietly();

        return $relativePath;
    }

    /**
     * Cetak linimasa lengkap perlindungan atasan langsung sebagai berkas PDF.
     */
    public function downloadLinimasa(KasusDisiplin $kasus): \Symfony\Component\HttpFoundation\Response
    {
        $kasus->loadMissing(['pegawai.jabatan', 'atasanLangsung.jabatan', 'bidang', 'temuans.creator', 'dokumens', 'statusLogs.aktor']);
        $pengaturan = PengaturanAplikasi::getPengaturan();

        $pdf = Pdf::loadView('pdf.disiplin-linimasa', [
            'kasus' => $kasus,
            'pengaturan' => $pengaturan,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('linimasa-' . str_replace('/', '-', $kasus->nomor_register) . '.pdf');
    }
}
