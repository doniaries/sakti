<?php

namespace Database\Seeders;

use App\Enums\NamaBank;
use App\Models\Bidang;
use App\Models\DetailPengajuanSpj;
use App\Models\MasterBarang;
use App\Models\MasterKegiatan;
use App\Models\MasterSubKegiatan;
use App\Models\MasterToko;
use App\Models\PengajuanSpj;
use App\Models\RincianAnggaranBelanja;
use App\Models\RiwayatStatusSpj;
use App\Models\StokBarang;
use App\Models\TransaksiBarang;
use App\Models\User;
use App\Models\VerifikasiSpj;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SpjSimulasiSeeder extends Seeder
{
    /**
     * Seeder 4 SPJ per Bidang (16 SPJ total) yang aman & idempoten untuk simulasi penuh:
     * - Tahapan: diajukan, menunggu_realisasi, menunggu_verifikasi_pptk, dicairkan
     * - Mempengaruhi nilai uang (realisasi RKA) & stok barang (StokBarang + TransaksiBarang) di semua bidang
     */
    public function run(): void
    {
        $toko = MasterToko::firstOrCreate(
            ['nama_toko' => 'Toko Sinar Jaya ATK'],
            [
                'nama_pemilik' => 'Hendra Putra',
                'telepon' => '0813-7411-2233',
                'alamat' => 'Pasar Inpres Muaro Sijunjung',
                'nama_bank' => NamaBank::BANK_NAGARI->value,
                'nomor_rekening' => '0700.0210.33412-1',
                'is_active' => true,
            ]
        );

        $paUser = User::where('name', 'like', '%AFRINELDI%')->first() ?? User::first();
        $ppkUser = User::where('name', 'like', '%NOFRIZAL%')->first() ?? User::skip(1)->first() ?? $paUser;
        $bendaharaUser = User::where('name', 'like', '%WIWIRNA%')->first() ?? User::skip(2)->first() ?? $paUser;

        $bidangs = Bidang::with('users')->orderBy('id')->get();
        $masterBarangs = MasterBarang::query()->orderBy('id')->get();
        $now = Carbon::now();

        $tahapanList = [
            ['status' => 'diajukan', 'label' => 'Pengajuan Nota Pesanan ATK & Operasional'],
            ['status' => 'menunggu_realisasi', 'label' => 'Pesanan Disetujui PPTK (Siap Cetak & Upload Kwitansi)'],
            ['status' => 'menunggu_verifikasi_pptk', 'label' => 'Realisasi Belanja Menunggu Verifikasi PPTK'],
            ['status' => 'dicairkan', 'label' => 'SPJ Lunas Dicairkan & Masuk Stok Bidang'],
        ];

        $totalCreated = 0;

        DB::transaction(function () use ($bidangs, $toko, $paUser, $ppkUser, $bendaharaUser, $masterBarangs, $now, $tahapanList, &$totalCreated): void {
            foreach ($bidangs as $bidang) {
                $pptkUser = User::find($bidang->kepala_id) ?? $bidang->users->first() ?? $paUser;
                $stafUser = $bidang->users->where('id', '!=', $pptkUser?->id)->first() ?? $pptkUser ?? $paUser;

                $subKegiatan = MasterSubKegiatan::whereHas('kegiatan', fn ($q) => $q->where('bidang_id', $bidang->id))->first()
                    ?? MasterSubKegiatan::first();
                $kegiatan = $subKegiatan?->kegiatan ?? MasterKegiatan::where('bidang_id', $bidang->id)->first() ?? MasterKegiatan::first();

                $rkaList = RincianAnggaranBelanja::query()
                    ->when($subKegiatan, fn ($q) => $q->where('sub_kegiatan_id', $subKegiatan->id))
                    ->get();

                foreach ($tahapanList as $idx => $tahap) {
                    $urutan = $idx + 1;
                    $nomorPengajuan = sprintf('SIM-SPJ-B%d-%02d', $bidang->id, $urutan);
                    $status = $tahap['status'];
                    $tgl = $now->copy()->subDays(10 - $urutan);

                    $spj = PengajuanSpj::firstOrCreate(
                        ['nomor_pengajuan' => $nomorPengajuan],
                        [
                            'user_id' => $stafUser->id,
                            'bidang_id' => $bidang->id,
                            'kegiatan_id' => $kegiatan?->id ?? 1,
                            'sub_kegiatan_id' => $subKegiatan?->id ?? 1,
                            'tahun_anggaran' => (int) $now->year,
                            'metode_pengadaan' => 'non_katalog',
                            'jenis_belanja' => 'barang_jasa',
                            'tanggal_pengajuan' => $tgl->toDateString(),
                            'tanggal_batas_pengiriman' => $tgl->copy()->addDays(5)->toDateString(),
                            'total_nilai_rencana' => 0,
                            'total_nilai_realisasi' => 0,
                            'ppn_persen' => 0,
                            'pph22_persen' => 0,
                            'status' => $status,
                            'master_toko_id' => $toko->id,
                            'nama_toko' => $toko->nama_toko,
                            'alamat_toko' => $toko->alamat,
                            'telepon_toko' => $toko->telepon,
                            'nama_bank' => $toko->nama_bank,
                            'metode_pembayaran' => 'Non Tunai / Transfer Bank',
                            'penerima_nama' => $toko->nama_pemilik,
                            'penerima_identitas' => $toko->nomor_rekening,
                            'pptk_user_id' => $status !== 'diajukan' ? $pptkUser?->id : null,
                            'ppk_user_id' => $status === 'dicairkan' ? $ppkUser?->id : null,
                            'pa_user_id' => $status === 'dicairkan' ? $paUser?->id : null,
                            'bendahara_user_id' => $status === 'dicairkan' ? $bendaharaUser?->id : null,
                            'tanggal_dicairkan' => $status === 'dicairkan' ? $tgl->copy()->addDays(2)->toDateString() : null,
                            'nomor_bku' => $status === 'dicairkan' ? sprintf('BKU/SIM/%02d/%02d', $bidang->id, $urutan) : null,
                            'file_nota_penjual' => in_array($status, ['menunggu_verifikasi_pptk', 'dicairkan'], true) ? "spj/simulasi/nota-{$nomorPengajuan}.pdf" : null,
                            'file_kwitansi' => in_array($status, ['menunggu_verifikasi_pptk', 'dicairkan'], true) ? "spj/simulasi/kwitansi-{$nomorPengajuan}.pdf" : null,
                            'file_dokumentasi_barang' => in_array($status, ['menunggu_verifikasi_pptk', 'dicairkan'], true) ? "spj/simulasi/foto-{$nomorPengajuan}.png" : null,
                        ]
                    );

                    if (in_array($status, ['menunggu_verifikasi_pptk', 'dicairkan'], true)) {
                        $notaPath = $spj->file_nota_penjual ?: "spj/simulasi/nota-{$nomorPengajuan}.pdf";
                        $kwitansiPath = $spj->file_kwitansi ?: "spj/simulasi/kwitansi-{$nomorPengajuan}.pdf";
                        $fotoPath = "spj/simulasi/foto-{$nomorPengajuan}.png";

                        if (! $spj->file_nota_penjual || ! $spj->file_kwitansi || $spj->file_dokumentasi_barang !== $fotoPath) {
                            $spj->updateQuietly([
                                'file_nota_penjual' => $notaPath,
                                'file_kwitansi' => $kwitansiPath,
                                'file_dokumentasi_barang' => $fotoPath,
                            ]);
                        }

                        Storage::disk('public')->makeDirectory('spj/simulasi');
                        if (! Storage::disk('public')->exists($notaPath)) {
                            Storage::disk('public')->put($notaPath, Pdf::loadHTML("<h3>FAKTUR / NOTA PENJUAL (SIMULASI)</h3><p>No SPJ: <b>{$nomorPengajuan}</b><br>Toko: {$toko->nama_toko}</p><p>Status: LUNAS</p>")->output());
                        }
                        if (! Storage::disk('public')->exists($kwitansiPath)) {
                            Storage::disk('public')->put($kwitansiPath, Pdf::loadHTML("<h3>KWITANSI TTD BASAH (SIMULASI)</h3><p>No SPJ: <b>{$nomorPengajuan}</b><br>Penerima: {$toko->nama_pemilik}</p><p>Telah ditandatangani & distempel.</p>")->output());
                        }
                        if (! Storage::disk('public')->exists($fotoPath)) {
                            Storage::disk('public')->put($fotoPath, $this->generateDummyPhotoPng($nomorPengajuan, $bidang->nama, $toko->nama_toko));
                        }
                    }

                    if (! $spj->wasRecentlyCreated) {
                        continue;
                    }

                    $totalCreated++;

                    $barang1 = $masterBarangs->get(($bidang->id + $idx) % max(1, $masterBarangs->count()));
                    $barang2 = $masterBarangs->get(($bidang->id + $idx + 1) % max(1, $masterBarangs->count()));
                    $rka1 = $rkaList->get($idx % max(1, $rkaList->count())) ?? RincianAnggaranBelanja::first();

                    $items = [
                        ['barang' => $barang1, 'nama' => $barang1?->nama_barang ?? "Kertas HVS A4 ({$bidang->nama})", 'satuan' => 'Rim', 'qty' => 5 + $urutan, 'harga' => 60000],
                        ['barang' => $barang2, 'nama' => $barang2?->nama_barang ?? "Tinta & ATK ({$bidang->nama})", 'satuan' => 'Buah', 'qty' => 4 + $urutan, 'harga' => 45000],
                    ];

                    $totalNominal = 0;
                    foreach ($items as $it) {
                        $subtotal = $it['qty'] * $it['harga'];
                        $totalNominal += $subtotal;

                        DetailPengajuanSpj::create([
                            'pengajuan_spj_id' => $spj->id,
                            'rincian_anggaran_belanja_id' => $rka1?->id,
                            'kode_rekening_id' => $rka1?->kode_rekening_id ?? 1,
                            'master_barang_id' => $it['barang']?->id,
                            'nama_item_belanja' => $it['nama'],
                            'satuan' => $it['satuan'],
                            'kuantitas' => $it['qty'],
                            'harga_satuan' => $it['harga'],
                            'subtotal' => $subtotal,
                            'kuantitas_realisasi' => $it['qty'],
                            'harga_realisasi' => $it['harga'],
                            'subtotal_realisasi' => $subtotal,
                        ]);

                        // Jika status dicairkan: perbarui realisasi uang RKA & tambah stok barang bidang
                        if ($status === 'dicairkan') {
                            if ($rka1) {
                                $rka1->increment('volume_realisasi', $it['qty']);
                                $rka1->increment('nilai_realisasi', $subtotal);
                            }

                            if ($it['barang']) {
                                $stok = StokBarang::firstOrCreate(
                                    ['bidang_id' => $bidang->id, 'master_barang_id' => $it['barang']->id],
                                    ['stok_tersedia' => 0]
                                );
                                $stok->increment('stok_tersedia', $it['qty']);

                                TransaksiBarang::create([
                                    'bidang_id' => $bidang->id,
                                    'master_barang_id' => $it['barang']->id,
                                    'jenis_transaksi' => 'masuk',
                                    'jumlah' => $it['qty'],
                                    'harga_satuan' => $it['harga'],
                                    'nilai_barang' => $subtotal,
                                    'tanggal_transaksi' => $tgl->toDateString(),
                                    'keterangan' => "Realisasi SPJ {$nomorPengajuan}",
                                    'created_by' => $stafUser->id,
                                ]);
                            }
                        }
                    }

                    $spj->updateQuietly([
                        'total_nilai_rencana' => $totalNominal,
                        'total_nilai_realisasi' => $totalNominal,
                        'nilai_bersih' => $totalNominal,
                    ]);

                    RiwayatStatusSpj::create([
                        'pengajuan_spj_id' => $spj->id,
                        'status_sebelumnya' => 'draft',
                        'status_berikutnya' => $status,
                        'user_id' => $stafUser->id,
                        'peran_saat_tindakan' => 'staf',
                        'catatan' => $tahap['label'],
                    ]);

                    if ($status !== 'diajukan' && $pptkUser) {
                        VerifikasiSpj::create([
                            'pengajuan_spj_id' => $spj->id,
                            'tahap' => 'pptk',
                            'user_id' => $pptkUser->id,
                            'checklist_data' => ['sp1' => 'Nota Pesanan Disetujui PPTK'],
                            'catatan' => 'Disetujui untuk proses kwitansi & realisasi.',
                            'is_approved' => true,
                        ]);
                    }
                }
            }
        });

        $this->command?->info("SpjSimulasiSeeder selesai: {$totalCreated} SPJ simulasi baru dibuat (4 per bidang, mempengaruhi nilai uang & stok).");
    }

    /**
     * Buat gambar PNG dummy untuk simulasi foto dokumentasi barang (ukuran kecil < 20 KB).
     */
    private function generateDummyPhotoPng(string $nomor, string $bidang, string $toko): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }

        $img = imagecreatetruecolor(720, 420);
        $bg = imagecolorallocate($img, 241, 245, 249);
        $header = imagecolorallocate($img, 15, 118, 110);
        $card = imagecolorallocate($img, 255, 255, 255);
        $border = imagecolorallocate($img, 203, 213, 225);
        $dark = imagecolorallocate($img, 15, 23, 42);
        $muted = imagecolorallocate($img, 71, 85, 105);
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefilledrectangle($img, 0, 0, 720, 420, $bg);
        imagefilledrectangle($img, 30, 30, 690, 390, $card);
        imagerectangle($img, 30, 30, 690, 390, $border);
        imagefilledrectangle($img, 30, 30, 690, 90, $header);

        imagestring($img, 5, 50, 52, 'FOTO DOKUMENTASI FISIK BARANG (SIMULASI)', $white);
        imagestring($img, 4, 50, 125, "No. SPJ : {$nomor}", $dark);
        imagestring($img, 4, 50, 160, "Bidang  : {$bidang}", $muted);
        imagestring($img, 4, 50, 195, "Rekanan : {$toko}", $muted);
        imagestring($img, 3, 50, 250, 'Status  : Barang diterima lengkap & kondisi baik.', $dark);
        imagestring($img, 2, 50, 345, 'Generated by SAKTI SpjSimulasiSeeder', $muted);

        ob_start();
        imagepng($img);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }
}
