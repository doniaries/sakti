<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Hibah;
use App\Models\HibahDetailLpj;
use App\Models\HibahKegiatan;
use App\Models\HibahLpj;
use App\Models\HibahPencairan;
use App\Models\HibahRincian;
use App\Models\HibahSpj;
use App\Models\HibahSpjDetail;
use App\Models\MasterToko;
use App\Models\PenerimaHibah;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class HibahSimulasiSeeder extends Seeder
{
    /**
     * Seeder lengkap Hibah & SPJ/LPJ Hibah untuk simulasi:
     * - Melengkapi akun User Hibah (Bendahara & Ketua Organisasi)
     * - Membuat Hibah, Kegiatan, Rincian, Pencairan Termin, serta LPJ Hibah beserta detailnya
     */
    public function run(): void
    {
        $role = Role::firstOrCreate(['name' => 'penerima_hibah', 'guard_name' => 'web']);
        $bendaharaDinas = User::where('name', 'like', '%WIWIRNA%')->first() ?? User::first();
        $bidangPariwisata = Bidang::where('nama', 'like', '%Pariwisata%')->first() ?? Bidang::first();
        $bidangPor = Bidang::where('nama', 'like', '%Pemuda%')->first() ?? $bidangPariwisata;
        $tahun = (int) now('Asia/Jakarta')->year;

        $organisasis = [
            [
                'lembaga' => 'BP Geopark Ranah Minang Silokek',
                'bidang_id' => $bidangPariwisata?->id,
                'email_bendahara' => 'geopark@sijunjung.go.id',
                'nama_bendahara' => 'Siti Rahma (Bendahara Geopark)',
                'email_ketua' => 'ketua.geopark@sijunjung.go.id',
                'nama_ketua' => 'Drs. Hendrianto (Ketua Geopark)',
                'bank' => 'Bank Nagari',
                'rekening' => '2100.0101.000123-4',
                'npwp' => '01.234.567.8-201.000',
                'alamat' => 'Muaro Sijunjung, Kab. Sijunjung',
                'judul' => 'Pengelolaan & Promosi Geopark Ranah Minang Silokek TA ' . $tahun,
                'status_hibah' => 'berjalan',
                'sk' => "188.45/101/KPTS-BPT/{$tahun}",
                'nphd' => "420/01/NPHD-PARPORA/{$tahun}",
                'pagu' => 150000000,
                'termins' => [
                    ['ke' => 1, 'jumlah' => 75000000, 'lpj_status' => 'disampaikan'],
                ],
            ],
            [
                'lembaga' => 'KONI Kabupaten Sijunjung',
                'bidang_id' => $bidangPor?->id,
                'email_bendahara' => 'koni@sijunjung.go.id',
                'nama_bendahara' => 'Rina Marlina (Bendahara KONI)',
                'email_ketua' => 'ketua.koni@sijunjung.go.id',
                'nama_ketua' => 'H. Rusdianto, SH (Ketua KONI)',
                'bank' => 'Bank Nagari',
                'rekening' => '2100.0101.000201-1',
                'npwp' => '01.234.567.8-202.000',
                'alamat' => 'Jl. Prof. M. Yamin, Muaro Sijunjung',
                'judul' => 'Pembinaan Cabang Olahraga Prestasi KONI Kab. Sijunjung TA ' . $tahun,
                'status_hibah' => 'berjalan',
                'sk' => "188.45/102/KPTS-BPT/{$tahun}",
                'nphd' => "420/02/NPHD-PARPORA/{$tahun}",
                'pagu' => 200000000,
                'termins' => [
                    ['ke' => 1, 'jumlah' => 100000000, 'lpj_status' => 'diterima'],
                    ['ke' => 2, 'jumlah' => 50000000, 'lpj_status' => null],
                ],
            ],
            [
                'lembaga' => 'Kwarcab Gerakan Pramuka Sijunjung',
                'bidang_id' => $bidangPor?->id,
                'email_bendahara' => 'pramuka@sijunjung.go.id',
                'nama_bendahara' => 'Dewi Sartika (Bendahara Pramuka)',
                'email_ketua' => 'ketua.pramuka@sijunjung.go.id',
                'nama_ketua' => 'Drs. Syamsul Bahri (Ketua Kwarcab)',
                'bank' => 'Bank Nagari',
                'rekening' => '2100.0101.000203-3',
                'npwp' => '01.234.567.8-203.000',
                'alamat' => 'Muaro Sijunjung, Kab. Sijunjung',
                'judul' => 'Kegiatan Kepramukaan & Jambore Daerah Kwarcab Sijunjung TA ' . $tahun,
                'status_hibah' => 'berjalan',
                'sk' => "188.45/103/KPTS-BPT/{$tahun}",
                'nphd' => "420/03/NPHD-PARPORA/{$tahun}",
                'pagu' => 80000000,
                'termins' => [
                    ['ke' => 1, 'jumlah' => 40000000, 'lpj_status' => 'draft'],
                ],
            ],
            [
                'lembaga' => 'PMI Kabupaten Sijunjung',
                'bidang_id' => $bidangPor?->id,
                'email_bendahara' => 'pmi@sijunjung.go.id',
                'nama_bendahara' => 'Yulia Fitri (Bendahara PMI)',
                'email_ketua' => 'ketua.pmi@sijunjung.go.id',
                'nama_ketua' => 'dr. Arman Wijaya (Ketua PMI)',
                'bank' => 'Bank Nagari',
                'rekening' => '2100.0101.000202-2',
                'npwp' => '01.234.567.8-204.000',
                'alamat' => 'Muaro Sijunjung, Kab. Sijunjung',
                'judul' => 'Pelayanan Kepalangmerahan & Relawan PMR Kab. Sijunjung TA ' . $tahun,
                'status_hibah' => 'disetujui',
                'sk' => null,
                'nphd' => null,
                'pagu' => 60000000,
                'termins' => [],
            ],
        ];

        DB::transaction(function () use ($organisasis, $role, $bendaharaDinas, $tahun): void {
            foreach ($organisasis as $org) {
                $userBendahara = User::updateOrCreate(
                    ['email' => $org['email_bendahara']],
                    [
                        'name' => $org['nama_bendahara'],
                        'password' => Hash::make('parpora'),
                        'aktif' => true,
                    ]
                );
                if (! $userBendahara->hasRole($role)) {
                    $userBendahara->assignRole($role);
                }

                $userKetua = User::updateOrCreate(
                    ['email' => $org['email_ketua']],
                    [
                        'name' => $org['nama_ketua'],
                        'password' => Hash::make('parpora'),
                        'aktif' => true,
                    ]
                );
                if (! $userKetua->hasRole($role)) {
                    $userKetua->assignRole($role);
                }

                $penerima = PenerimaHibah::updateOrCreate(
                    ['nama_lembaga' => $org['lembaga']],
                    [
                        'jenis_penerima' => 'lembaga',
                        'dasar_pembentukan' => 'SK Pengurus / Akta Pendirian Organisasi',
                        'alamat' => $org['alamat'],
                        'nama_ketua' => $org['nama_ketua'],
                        'nama_bendahara' => $org['nama_bendahara'],
                        'nama_bank' => $org['bank'],
                        'nomor_rekening' => $org['rekening'],
                        'npwp' => $org['npwp'],
                        'email' => $org['email_bendahara'],
                        'user_id' => $userBendahara->id,
                        'ketua_user_id' => $userKetua->id,
                        'aktif' => true,
                    ]
                );

                $hibah = Hibah::firstOrCreate(
                    ['penerima_hibah_id' => $penerima->id, 'tahun_anggaran' => $tahun],
                    [
                        'bidang_id' => $org['bidang_id'],
                        'nomor_dpa_organisasi' => sprintf('DPA-HIBAH/%d/%03d', $tahun, $penerima->id),
                        'judul_usulan' => $org['judul'],
                        'latar_belakang' => 'Mendukung program kerja organisasi penerima hibah sesuai DPA Dinas Pariwisata Pemuda dan Olahraga.',
                        'total_usulan' => $org['pagu'],
                        'total_disetujui' => $org['pagu'],
                        'status' => $org['status_hibah'],
                        'nomor_sk_penetapan' => $org['sk'],
                        'tanggal_sk_penetapan' => $org['sk'] ? now('Asia/Jakarta')->subDays(20)->toDateString() : null,
                        'nomor_nphd' => $org['nphd'],
                        'tanggal_nphd' => $org['nphd'] ? now('Asia/Jakarta')->subDays(15)->toDateString() : null,
                    ]
                );

                if ($hibah->kegiatans()->count() === 0) {
                    $keg = HibahKegiatan::create([
                        'hibah_id' => $hibah->id,
                        'nama_kegiatan' => 'Pelaksanaan Program Utama ' . $org['lembaga'],
                        'output_kegiatan' => 'Terlaksananya program kerja sesuai NPHD',
                        'urutan' => 1,
                    ]);

                    $item1Nominal = round($org['pagu'] * 0.5);
                    $item2Nominal = $org['pagu'] - $item1Nominal;

                    HibahRincian::create([
                        'hibah_kegiatan_id' => $keg->id,
                        'uraian' => 'Belanja Perlengkapan & Bahan Kegiatan',
                        'spesifikasi' => 'Sesuai NPHD',
                        'kategori_belanja' => 'barang_jasa',
                        'volume' => 1,
                        'satuan' => 'Paket',
                        'harga_satuan' => $item1Nominal,
                        'harga_standar' => $item1Nominal,
                        'urutan' => 1,
                    ]);

                    HibahRincian::create([
                        'hibah_kegiatan_id' => $keg->id,
                        'uraian' => 'Belanja Honorarium, Konsumsi & Operasional Pelaksanaan',
                        'spesifikasi' => 'Sesuai NPHD',
                        'kategori_belanja' => 'barang_jasa',
                        'volume' => 1,
                        'satuan' => 'Paket',
                        'harga_satuan' => $item2Nominal,
                        'harga_standar' => $item2Nominal,
                        'urutan' => 2,
                    ]);
                }

                $firstRincian = $hibah->kegiatans()->first()?->rincians()->first();

                foreach ($org['termins'] as $t) {
                    $pencairan = HibahPencairan::firstOrCreate(
                        ['hibah_id' => $hibah->id, 'termin_ke' => $t['ke']],
                        [
                            'tanggal' => now('Asia/Jakarta')->subDays(10 - $t['ke'])->toDateString(),
                            'jumlah' => $t['jumlah'],
                            'keterangan' => "Pencairan Termin {$t['ke']} - {$org['lembaga']}",
                            'dicatat_oleh_id' => $bendaharaDinas?->id,
                        ]
                    );

                    if ($t['lpj_status'] !== null) {
                        $lpj = HibahLpj::firstOrCreate(
                            ['hibah_id' => $hibah->id, 'pencairan_id' => $pencairan->id],
                            [
                                'disusun_oleh_id' => $userBendahara->id,
                                'bidang_id' => $org['bidang_id'],
                                'tahun_anggaran' => $tahun,
                                'tanggal_disampaikan' => $t['lpj_status'] !== 'draft' ? now('Asia/Jakarta')->subDays(3)->toDateString() : null,
                                'periode' => "Termin {$t['ke']} TA {$tahun}",
                                'total_nilai_rencana' => $t['jumlah'],
                                'total_nilai_realisasi' => $t['jumlah'],
                                'status' => $t['lpj_status'],
                                'ttd_bendahara_penerima' => $org['nama_bendahara'],
                                'ttd_ketua_penerima' => $org['nama_ketua'],
                                'tanggal_ditandatangani' => now('Asia/Jakarta')->subDays(3)->toDateString(),
                            ]
                        );

                        if ($lpj->details()->count() === 0 && $firstRincian) {
                            $buktiPath = sprintf('hibah/simulasi-bukti-%02d-%02d.pdf', $hibah->id, $t['ke']);
                            HibahDetailLpj::create([
                                'hibah_lpj_id' => $lpj->id,
                                'hibah_rincian_id' => $firstRincian->id,
                                'nama_item_belanja' => 'Realisasi Belanja Termin ' . $t['ke'],
                                'satuan' => 'Paket',
                                'kuantitas' => 1,
                                'harga_satuan' => $t['jumlah'],
                                'kuantitas_realisasi' => 1,
                                'harga_realisasi' => $t['jumlah'],
                                'nomor_bukti' => sprintf('KW-HIBAH/%d/%02d-%02d', $tahun, $hibah->id, $t['ke']),
                                'file_bukti' => $buktiPath,
                            ]);
                        }
                        $buktiFile = sprintf('hibah/simulasi-bukti-%02d-%02d.pdf', $hibah->id, $t['ke']);
                        Storage::disk('public')->makeDirectory('hibah');
                        if (! Storage::disk('public')->exists($buktiFile)) {
                            Storage::disk('public')->put($buktiFile, Pdf::loadHTML("<h3>BUKTI LPJ HIBAH (SIMULASI)</h3><p>Lembaga: <b>{$org['lembaga']}</b><br>Termin ke-{$t['ke']}</p>")->output());
                        }
                    }
                }

                $hibah->recalculateTotals();

                // Seed 4 SPJ Hibah per organisasi yang berjalan (alur Bendahara -> Ketua -> Cair)
                if ($org['status_hibah'] === 'berjalan') {
                    $toko = MasterToko::first();
                    $spjTahapan = [
                        'draft',
                        'menunggu_persetujuan_ketua',
                        'disetujui_ketua',
                        'dicairkan',
                    ];
                    foreach ($spjTahapan as $idxSpj => $stSpj) {
                        $noSpj = sprintf('SIM-SPJ-HIBAH-%d-%02d', $hibah->id, $idxSpj + 1);
                        $spjHibah = HibahSpj::firstOrCreate(
                            ['nomor_spj' => $noSpj],
                            [
                                'hibah_id' => $hibah->id,
                                'hibah_rincian_id' => $firstRincian?->id,
                                'bendahara_user_id' => $userBendahara->id,
                                'ketua_user_id' => $userKetua->id,
                                'tahun_anggaran' => $tahun,
                                'tanggal_pengajuan' => now('Asia/Jakarta')->subDays(5 - $idxSpj)->toDateString(),
                                'tanggal_batas_pengiriman' => now('Asia/Jakarta')->addDays(5)->toDateString(),
                                'master_toko_id' => $toko?->id,
                                'nama_toko' => $toko?->nama_toko ?? 'Toko Sinar Jaya ATK',
                                'alamat_toko' => $toko?->alamat ?? 'Muaro Sijunjung',
                                'telepon_toko' => $toko?->telepon ?? '0813-7411-2233',
                                'nama_bank' => 'Bank Nagari',
                                'metode_pembayaran' => 'Non Tunai / Transfer Bank',
                                'penerima_nama' => $toko?->nama_pemilik ?? 'Hendra Putra',
                                'penerima_identitas' => $toko?->nomor_rekening ?? '0700.0210.33412-1',
                                'status' => $stSpj,
                                'tanggal_persetujuan_ketua' => in_array($stSpj, ['disetujui_ketua', 'dicairkan'], true) ? now('Asia/Jakarta')->subDays(2) : null,
                                'tanggal_dicairkan' => $stSpj === 'dicairkan' ? now('Asia/Jakarta')->subDay()->toDateString() : null,
                                'nomor_bukti_kas' => $stSpj === 'dicairkan' ? sprintf('BKU-HIBAH/%d/%02d', $hibah->id, $idxSpj + 1) : null,
                                'file_nota_penjual' => $stSpj === 'dicairkan' ? "hibah-spj/simulasi/nota-{$noSpj}.pdf" : null,
                                'file_kwitansi' => $stSpj === 'dicairkan' ? "hibah-spj/simulasi/kwitansi-{$noSpj}.pdf" : null,
                                'file_dokumentasi_barang' => $stSpj === 'dicairkan' ? "hibah-spj/simulasi/foto-{$noSpj}.png" : null,
                            ]
                        );

                        if ($stSpj === 'dicairkan') {
                            $hNota = $spjHibah->file_nota_penjual ?: "hibah-spj/simulasi/nota-{$noSpj}.pdf";
                            $hKwitansi = $spjHibah->file_kwitansi ?: "hibah-spj/simulasi/kwitansi-{$noSpj}.pdf";
                            $hFoto = "hibah-spj/simulasi/foto-{$noSpj}.png";

                            if (! $spjHibah->file_nota_penjual || ! $spjHibah->file_kwitansi || $spjHibah->file_dokumentasi_barang !== $hFoto) {
                                $spjHibah->updateQuietly([
                                    'file_nota_penjual' => $hNota,
                                    'file_kwitansi' => $hKwitansi,
                                    'file_dokumentasi_barang' => $hFoto,
                                ]);
                            }

                            Storage::disk('public')->makeDirectory('hibah-spj/simulasi');
                            if (! Storage::disk('public')->exists($hNota)) {
                                Storage::disk('public')->put($hNota, Pdf::loadHTML("<h3>FAKTUR / NOTA TOKO HIBAH (SIMULASI)</h3><p>No: <b>{$noSpj}</b><br>Organisasi: {$org['lembaga']}</p>")->output());
                            }
                            if (! Storage::disk('public')->exists($hKwitansi)) {
                                Storage::disk('public')->put($hKwitansi, Pdf::loadHTML("<h3>KWITANSI HIBAH TTD BASAH (SIMULASI)</h3><p>No: <b>{$noSpj}</b><br>Organisasi: {$org['lembaga']}</p>")->output());
                            }
                            if (! Storage::disk('public')->exists($hFoto)) {
                                Storage::disk('public')->put($hFoto, $this->generateDummyPhotoPng($noSpj, $org['lembaga']));
                            }
                        }

                        if ($spjHibah->wasRecentlyCreated) {
                            HibahSpjDetail::create([
                                'hibah_spj_id' => $spjHibah->id,
                                'nama_item_belanja' => 'Perlengkapan & Bahan Kegiatan ' . $org['lembaga'],
                                'satuan' => 'Paket',
                                'kuantitas' => 1 + $idxSpj,
                                'harga_satuan' => 500000,
                            ]);
                        }
                    }
                }
            }
        });

        $this->command?->info('HibahSimulasiSeeder selesai: 4 organisasi, 8 akun (Ketua & Bendahara, password: "parpora"), pencairan termin & LPJ Hibah siap disimulasikan.');
    }

    /**
     * Buat gambar PNG dummy untuk simulasi foto dokumentasi barang hibah.
     */
    private function generateDummyPhotoPng(string $nomor, string $lembaga): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }

        $img = imagecreatetruecolor(720, 420);
        $bg = imagecolorallocate($img, 248, 250, 252);
        $header = imagecolorallocate($img, 180, 83, 9);
        $card = imagecolorallocate($img, 255, 255, 255);
        $border = imagecolorallocate($img, 203, 213, 225);
        $dark = imagecolorallocate($img, 15, 23, 42);
        $muted = imagecolorallocate($img, 71, 85, 105);
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefilledrectangle($img, 0, 0, 720, 420, $bg);
        imagefilledrectangle($img, 30, 30, 690, 390, $card);
        imagerectangle($img, 30, 30, 690, 390, $border);
        imagefilledrectangle($img, 30, 30, 690, 90, $header);

        imagestring($img, 5, 50, 52, 'FOTO DOKUMENTASI BARANG HIBAH (SIMULASI)', $white);
        imagestring($img, 4, 50, 125, "No. SPJ  : {$nomor}", $dark);
        imagestring($img, 4, 50, 160, "Lembaga  : {$lembaga}", $muted);
        imagestring($img, 3, 50, 230, 'Status   : Dokumentasi fisik barang sesuai rincian.', $dark);
        imagestring($img, 2, 50, 345, 'Generated by SAKTI HibahSimulasiSeeder', $muted);

        ob_start();
        imagepng($img);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }
}
