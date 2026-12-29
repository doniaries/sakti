<?php

namespace Database\Seeders;

use App\Enums\AnggaranRole;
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
     * Seeder simulasi SPJ Dinas lengkap & realistis:
     * - 9 tahapan alur SPJ × 3 pengajuan per tahapan = 27 SPJ simulasi
     * - PPTK diambil dari Kabid masing-masing bidang (atau JF jika ditunjuk sebagai PPTK), tidak pernah Superadmin
     * - PPK, PA, Bendahara diambil sesuai `anggaran_role` resmi
     * - Mempengaruhi realisasi RKA & stok barang bidang pada status dicairkan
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

        $excludeSuperadmin = fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['super_admin', 'superadmin']));

        $paUser = User::where('anggaran_role', AnggaranRole::PA->value)->tap($excludeSuperadmin)->first()
            ?? User::where('name', 'like', '%AFRINELDI%')->tap($excludeSuperadmin)->first();
        $ppkUser = User::where('anggaran_role', AnggaranRole::PPK->value)->tap($excludeSuperadmin)->first()
            ?? User::where('name', 'like', '%JULHARDIANTO%')->tap($excludeSuperadmin)->first();
        $bendaharaUser = User::where('anggaran_role', AnggaranRole::BENDAHARA->value)->tap($excludeSuperadmin)->first()
            ?? User::where('name', 'like', '%WIWIRNA%')->tap($excludeSuperadmin)->first();

        $bidangs = Bidang::with(['users' => fn ($q) => $q->with('roles')])->orderBy('id')->get();
        $masterBarangs = MasterBarang::query()->orderBy('id')->get();
        $now = Carbon::now();

        $tahapanList = [
            ['kode' => 'DRF', 'status' => 'draft', 'label' => 'Draft Nota Pesanan ATK & Operasional'],
            ['kode' => 'AJU', 'status' => 'diajukan', 'label' => 'Nota Pesanan Menunggu Persetujuan PPTK'],
            ['kode' => 'RLS', 'status' => 'menunggu_realisasi', 'label' => 'Pesanan Disetujui PPTK (Siap Cetak & Upload Bahan)'],
            ['kode' => 'VPK', 'status' => 'menunggu_verifikasi_pptk', 'label' => 'Bahan & Kwitansi Menunggu Verifikasi PPTK'],
            ['kode' => 'REV', 'status' => 'revisi_pptk', 'label' => 'Dikembalikan untuk Perbaikan Bahan / Lampiran'],
            ['kode' => 'PPK', 'status' => 'menunggu_verifikasi_ppk', 'label' => 'Berkas SPJ Menunggu Verifikasi PPK'],
            ['kode' => 'PA',  'status' => 'menunggu_persetujuan_pa', 'label' => 'Berkas SPJ Menunggu Pengesahan PA'],
            ['kode' => 'BND', 'status' => 'menunggu_verifikasi_bendahara', 'label' => 'Berkas SPJ Menunggu Uji Kas Bendahara'],
            ['kode' => 'LNS', 'status' => 'dicairkan', 'label' => 'SPJ Lunas Dicairkan & Masuk Stok Bidang'],
        ];

        $jenisList = ['barang_jasa', 'makan_minum', 'bbm'];
        $totalCreated = 0;

        DB::transaction(function () use ($bidangs, $toko, $paUser, $ppkUser, $bendaharaUser, $masterBarangs, $now, $tahapanList, $jenisList, &$totalCreated): void {
            // Pastikan data simulasi lama (jika ada) tidak memakai akun Superadmin sebagai PPTK/Pemohon
            $nonAdminPool = [];
            foreach ($bidangs as $b) {
                $pegawaiBidang = $b->users->filter(fn ($u) => ! $u->hasAnyRole(['super_admin', 'superadmin']))->values();
                $kabid = $pegawaiBidang->firstWhere('id', $b->kepala_id)
                    ?? $pegawaiBidang->first(fn ($u) => $u->anggaran_role === AnggaranRole::PPTK)
                    ?? $pegawaiBidang->first(fn ($u) => $u->hasRole('kabid'));
                $jfPptk = $pegawaiBidang->filter(fn ($u) => $u->id !== $kabid?->id && ($u->anggaran_role === AnggaranRole::PPTK || $u->hasRole('jf')))->values();
                $stafList = $pegawaiBidang->filter(fn ($u) => ! in_array($u->id, array_filter([$kabid?->id, $paUser?->id, $ppkUser?->id, $bendaharaUser?->id]), true))->values();

                $nonAdminPool[$b->id] = [
                    'bidang' => $b,
                    'kabid' => $kabid,
                    'jf_pptk' => $jfPptk,
                    'staf' => $stafList->isNotEmpty() ? $stafList : collect([$kabid])->filter(),
                ];
            }

            $bidangIds = $bidangs->pluck('id')->values();
            $bidangCount = max(1, $bidangIds->count());

            foreach ($tahapanList as $tIdx => $tahap) {
                $status = $tahap['status'];

                for ($copy = 1; $copy <= 3; $copy++) {
                    $bidangId = $bidangIds->get(($tIdx + $copy - 1) % $bidangCount);
                    $pool = $nonAdminPool[$bidangId];
                    $bidang = $pool['bidang'];

                    // Ambil PPTK dari Kabid, atau JF yang ditunjuk sebagai PPTK pada salinan ke-3 jika tersedia
                    $pptkCandidates = collect([$pool['kabid']])->merge($pool['jf_pptk'])->filter()->values();
                    $pptkUser = ($copy === 3 && $pool['jf_pptk']->isNotEmpty())
                        ? $pool['jf_pptk']->first()
                        : ($pptkCandidates->first() ?? $paUser);

                    $stafUser = $pool['staf']->get(($copy - 1) % max(1, $pool['staf']->count())) ?? $pptkUser;
                    $jenisBelanja = $jenisList[($tIdx + $copy - 1) % count($jenisList)];

                    $nomorPengajuan = sprintf('SIM-SPJ-%s-%02d', $tahap['kode'], $copy);
                    $tgl = $now->copy()->subDays(12 - $tIdx - $copy);

                    $hasBahan = in_array($status, ['menunggu_verifikasi_pptk', 'revisi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true);
                    $passedPptk = in_array($status, ['menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true);
                    $passedPpk = in_array($status, ['menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true);
                    $passedPa = in_array($status, ['menunggu_verifikasi_bendahara', 'dicairkan'], true);

                    $subKegiatan = MasterSubKegiatan::whereHas('kegiatan', fn ($q) => $q->where('bidang_id', $bidang->id))->first()
                        ?? MasterSubKegiatan::first();
                    $kegiatan = $subKegiatan?->kegiatan ?? MasterKegiatan::where('bidang_id', $bidang->id)->first() ?? MasterKegiatan::first();
                    $rka1 = RincianAnggaranBelanja::query()
                        ->when($subKegiatan, fn ($q) => $q->where('sub_kegiatan_id', $subKegiatan->id))
                        ->first() ?? RincianAnggaranBelanja::first();

                    $spj = PengajuanSpj::firstOrCreate(
                        ['nomor_pengajuan' => $nomorPengajuan],
                        [
                            'user_id' => $stafUser->id,
                            'bidang_id' => $bidang->id,
                            'kegiatan_id' => $kegiatan?->id ?? 1,
                            'sub_kegiatan_id' => $subKegiatan?->id ?? 1,
                            'tahun_anggaran' => (int) $now->year,
                            'metode_pengadaan' => 'non_katalog',
                            'jenis_belanja' => $jenisBelanja,
                            'tanggal_pengajuan' => $tgl->toDateString(),
                            'tanggal_batas_pengiriman' => $tgl->copy()->addDays(5)->toDateString(),
                            'total_nilai_rencana' => 0,
                            'total_nilai_realisasi' => 0,
                            'ppn_persen' => 0,
                            'pph22_persen' => 0,
                            'status' => $status,
                            'catatan_revisi' => $status === 'revisi_pptk' ? 'Mohon unggah ulang foto fisik barang yang lebih jelas dan sesuaikan nominal faktur toko.' : null,
                            'master_toko_id' => $toko->id,
                            'nama_toko' => $toko->nama_toko,
                            'alamat_toko' => $toko->alamat,
                            'telepon_toko' => $toko->telepon,
                            'nama_bank' => $toko->nama_bank,
                            'metode_pembayaran' => 'Non Tunai / Transfer Bank',
                            'penerima_nama' => $toko->nama_pemilik,
                            'penerima_identitas' => $toko->nomor_rekening,
                            'pptk_user_id' => $pptkUser?->id,
                            'ppk_user_id' => $passedPptk ? $ppkUser?->id : null,
                            'pa_user_id' => $passedPpk ? $paUser?->id : null,
                            'bendahara_user_id' => $passedPa ? $bendaharaUser?->id : null,
                            'tanggal_dicairkan' => $status === 'dicairkan' ? $tgl->copy()->addDays(2)->toDateString() : null,
                            'nomor_bku' => $status === 'dicairkan' ? sprintf('BKU/SIM/%s/%02d', $tahap['kode'], $copy) : null,
                            'file_nota_penjual' => $hasBahan ? "spj/simulasi/nota-{$nomorPengajuan}.pdf" : null,
                            'file_kwitansi' => $hasBahan ? "spj/simulasi/kwitansi-{$nomorPengajuan}.pdf" : null,
                            'file_dokumentasi_barang' => $hasBahan ? "spj/simulasi/foto-{$nomorPengajuan}.png" : null,
                        ]
                    );

                    // Pastikan selalu menggunakan PPTK Kabid/JF dan bukan Superadmin saat re-seed
                    $spj->updateQuietly([
                        'user_id' => $stafUser->id,
                        'pptk_user_id' => $pptkUser?->id,
                        'ppk_user_id' => $passedPptk ? $ppkUser?->id : null,
                        'pa_user_id' => $passedPpk ? $paUser?->id : null,
                        'bendahara_user_id' => $passedPa ? $bendaharaUser?->id : null,
                    ]);

                    if ($hasBahan) {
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

                        // Lengkapi seluruh syarat wajib sesuai MasterSyaratBelanja agar SPJ yang sudah masuk PPTK/PPK/PA/Bendahara lengkap 100%
                        $syaratFiles = (array) ($spj->dokumen_syarat_files ?? []);
                        $syaratList = \App\Models\MasterSyaratBelanja::forSpj($spj)->values();
                        $lastRequiredIdx = $syaratList->search(fn ($m) => $m->is_required && ! str_contains(strtolower($m->nama_syarat), 'nota') && ! str_contains(strtolower($m->nama_syarat), 'faktur') && ! str_contains(strtolower($m->nama_syarat), 'kwitansi') && ! str_contains(strtolower($m->nama_syarat), 'foto'));

                        foreach ($syaratList as $sIdx => $ms) {
                            $key = "syarat_{$ms->id}";
                            $low = strtolower($ms->nama_syarat);

                            if ($status === 'revisi_pptk' && $sIdx === $lastRequiredIdx) {
                                unset($syaratFiles[$key]);
                                continue;
                            }

                            if (str_contains($low, 'nota') || str_contains($low, 'faktur')) {
                                $syaratFiles[$key] = $notaPath;
                            } elseif (str_contains($low, 'kwitansi')) {
                                $syaratFiles[$key] = $kwitansiPath;
                            } elseif (str_contains($low, 'foto') || str_contains($low, 'dokumentasi')) {
                                $syaratFiles[$key] = $fotoPath;
                            } else {
                                $syaratPath = "spj/simulasi/syarat-{$nomorPengajuan}-{$ms->id}.pdf";
                                $syaratFiles[$key] = $syaratPath;
                                if (! Storage::disk('public')->exists($syaratPath)) {
                                    Storage::disk('public')->put(
                                        $syaratPath,
                                        Pdf::loadHTML("<h3>{$ms->nama_syarat} (SIMULASI)</h3><p>No SPJ: <b>{$nomorPengajuan}</b><br>Bidang: {$bidang->nama}<br>Keterangan: {$ms->keterangan}</p>")->output()
                                    );
                                }
                            }
                        }

                        $spj->updateQuietly(['dokumen_syarat_files' => $syaratFiles]);
                    }

                    $this->syncWorkflowAuditTrail($spj, $status, $stafUser, $pptkUser, $ppkUser, $paUser, $bendaharaUser, $tgl);

                    if (! $spj->wasRecentlyCreated) {
                        continue;
                    }

                    $totalCreated++;

                    $barang1 = $masterBarangs->get(($bidang->id + $tIdx + $copy) % max(1, $masterBarangs->count()));
                    $barang2 = $masterBarangs->get(($bidang->id + $tIdx + $copy + 1) % max(1, $masterBarangs->count()));

                    $items = [
                        ['barang' => $barang1, 'nama' => $barang1?->nama_barang ?? "Kertas HVS A4 ({$bidang->nama})", 'satuan' => 'Rim', 'qty' => 4 + $copy, 'harga' => 60000],
                        ['barang' => $barang2, 'nama' => $barang2?->nama_barang ?? "Tinta & ATK ({$bidang->nama})", 'satuan' => 'Buah', 'qty' => 3 + $copy, 'harga' => 45000],
                    ];

                    $totalNominal = 0;
                    $maksHargaRka = (float) ($rka1?->harga_satuan ?? 0);
                    foreach ($items as $it) {
                        $harga = $maksHargaRka > 0 ? min((float) $it['harga'], $maksHargaRka) : (float) $it['harga'];
                        $subtotal = $it['qty'] * $harga;
                        $totalNominal += $subtotal;

                        DetailPengajuanSpj::create([
                            'pengajuan_spj_id' => $spj->id,
                            'rincian_anggaran_belanja_id' => $rka1?->id,
                            'kode_rekening_id' => $rka1?->kode_rekening_id ?? 1,
                            'master_barang_id' => $it['barang']?->id,
                            'nama_item_belanja' => $it['nama'],
                            'satuan' => $it['satuan'],
                            'kuantitas' => $it['qty'],
                            'harga_satuan' => $harga,
                            'subtotal' => $subtotal,
                            'kuantitas_realisasi' => $it['qty'],
                            'harga_realisasi' => $harga,
                            'subtotal_realisasi' => $subtotal,
                        ]);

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
                }
            }

            // Perbaiki juga simulasi lama SIM-SPJ-B* jika masih memakai akun non-PPTK / Superadmin
            PengajuanSpj::where('nomor_pengajuan', 'like', 'SIM-SPJ-B%')->get()->each(function ($old) use ($nonAdminPool, $paUser, $ppkUser, $bendaharaUser): void {
                $pool = $nonAdminPool[$old->bidang_id] ?? null;
                if (! $pool) {
                    return;
                }
                $kabid = $pool['kabid'] ?? $paUser;
                $staf = $pool['staf']->first() ?? $kabid;
                $old->updateQuietly([
                    'user_id' => $staf->id,
                    'pptk_user_id' => $kabid?->id,
                    'ppk_user_id' => $old->ppk_user_id ? $ppkUser?->id : null,
                    'pa_user_id' => $old->pa_user_id ? $paUser?->id : null,
                    'bendahara_user_id' => $old->bendahara_user_id ? $bendaharaUser?->id : null,
                ]);

                if (in_array($old->status, ['menunggu_verifikasi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true)) {
                    $syaratFiles = (array) ($old->dokumen_syarat_files ?? []);
                    foreach (\App\Models\MasterSyaratBelanja::forSpj($old) as $ms) {
                        $key = "syarat_{$ms->id}";
                        if (! empty($syaratFiles[$key])) {
                            continue;
                        }
                        $syaratPath = "spj/simulasi/syarat-{$old->nomor_pengajuan}-{$ms->id}.pdf";
                        $syaratFiles[$key] = $syaratPath;
                        if (! Storage::disk('public')->exists($syaratPath)) {
                            Storage::disk('public')->put($syaratPath, Pdf::loadHTML("<h3>{$ms->nama_syarat} (SIMULASI)</h3><p>No SPJ: <b>{$old->nomor_pengajuan}</b></p>")->output());
                        }
                    }
                    $old->updateQuietly(['dokumen_syarat_files' => $syaratFiles]);
                }
            });
        });

        // Pastikan nilai_realisasi pada RKA ikut tersinkron dari seluruh SPJ yang sudah dicairkan
        $realisasiPerRka = DB::table('detail_pengajuan_spj as d')
            ->join('pengajuan_spj as p', 'p.id', '=', 'd.pengajuan_spj_id')
            ->where('p.status', 'dicairkan')
            ->whereNotNull('d.rincian_anggaran_belanja_id')
            ->selectRaw('d.rincian_anggaran_belanja_id, SUM(COALESCE(NULLIF(d.subtotal_realisasi, 0), d.subtotal, 0)) as total')
            ->groupBy('d.rincian_anggaran_belanja_id')
            ->pluck('total', 'd.rincian_anggaran_belanja_id');

        foreach ($realisasiPerRka as $rkaId => $total) {
            RincianAnggaranBelanja::whereKey($rkaId)->update(['nilai_realisasi' => (float) $total]);
        }

        // Isi realisasi simulasi (~35% pagu) pada RKA yang belum tersentuh agar demo tampak jelas
        RincianAnggaranBelanja::query()
            ->where(fn ($q) => $q->whereNull('nilai_realisasi')->orWhere('nilai_realisasi', 0))
            ->where('pagu_total', '>', 0)
            ->get(['id', 'pagu_total'])
            ->each(function (RincianAnggaranBelanja $rka): void {
                $pagu = (float) $rka->pagu_total;
                $simulasi = min($pagu, round(($pagu * 0.35) / 1000) * 1000);
                if ($simulasi > 0) {
                    $rka->update(['nilai_realisasi' => $simulasi]);
                }
            });

        $this->command?->info("SpjSimulasiSeeder selesai: {$totalCreated} SPJ simulasi baru dibuat (9 tahapan × 3 pengajuan, PPTK dari Kabid/JF).");
    }

    /**
     * Pastikan setiap SPJ simulasi terhubung lengkap dengan rantai RiwayatStatusSpj dan VerifikasiSpj sesuai tahapannya.
     */
    private function syncWorkflowAuditTrail(
        PengajuanSpj $spj,
        string $status,
        User $stafUser,
        ?User $pptkUser,
        ?User $ppkUser,
        ?User $paUser,
        ?User $bendaharaUser,
        Carbon $baseDate
    ): void {
        $chain = [];
        if ($status !== 'draft') {
            $chain[] = ['draft', 'diajukan', $stafUser->id, 'staf', 'Pengajuan Surat Pesanan diajukan ke PPTK.'];
        }
        if (in_array($status, ['menunggu_realisasi', 'menunggu_verifikasi_pptk', 'revisi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true)) {
            $chain[] = ['diajukan', 'menunggu_realisasi', $pptkUser?->id ?? $stafUser->id, 'pptk', 'Surat Pesanan disetujui PPTK.'];
        }
        if (in_array($status, ['menunggu_verifikasi_pptk', 'revisi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true)) {
            $chain[] = ['menunggu_realisasi', 'menunggu_verifikasi_pptk', $stafUser->id, 'staf', 'Kwitansi & berkas syarat diunggah untuk verifikasi PPTK.'];
        }
        if ($status === 'revisi_pptk') {
            $chain[] = ['menunggu_verifikasi_pptk', 'revisi_pptk', $pptkUser?->id ?? $stafUser->id, 'pptk', 'Dikembalikan untuk melengkapi syarat wajib.'];
        }
        if (in_array($status, ['menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true)) {
            $chain[] = ['menunggu_verifikasi_pptk', 'menunggu_verifikasi_ppk', $pptkUser?->id ?? $stafUser->id, 'pptk', 'Berkas SPJ diverifikasi sesuai oleh PPTK, diteruskan ke PPK.'];
        }
        if (in_array($status, ['menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true)) {
            $chain[] = ['menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', $ppkUser?->id ?? $stafUser->id, 'ppk', 'Kepatuhan anggaran & perpajakan sesuai, diteruskan ke PA.'];
        }
        if (in_array($status, ['menunggu_verifikasi_bendahara', 'dicairkan'], true)) {
            $chain[] = ['menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', $paUser?->id ?? $stafUser->id, 'pa', 'Disahkan Pengguna Anggaran, diteruskan ke Bendahara.'];
        }
        if ($status === 'dicairkan') {
            $chain[] = ['menunggu_verifikasi_bendahara', 'dicairkan', $bendaharaUser?->id ?? $stafUser->id, 'bendahara', 'Dana SPJ dicairkan dan dicatat pada BKU.'];
        }

        foreach ($chain as $i => [$prev, $next, $actorId, $peran, $note]) {
            RiwayatStatusSpj::firstOrCreate(
                [
                    'pengajuan_spj_id' => $spj->id,
                    'status_sebelumnya' => $prev,
                    'status_berikutnya' => $next,
                ],
                [
                    'user_id' => $actorId,
                    'peran_saat_tindakan' => $peran,
                    'catatan' => $note,
                    'created_at' => $baseDate->copy()->addHours($i + 1),
                ]
            );
        }

        $verifications = [];
        if (in_array($status, ['menunggu_realisasi', 'menunggu_verifikasi_pptk', 'revisi_pptk', 'menunggu_verifikasi_ppk', 'menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true) && $pptkUser) {
            $verifications['pptk'] = [$pptkUser->id, $status !== 'revisi_pptk', $status === 'revisi_pptk' ? 'Dikembalikan untuk melengkapi syarat wajib.' : 'Disetujui PPTK.'];
        }
        if (in_array($status, ['menunggu_persetujuan_pa', 'menunggu_verifikasi_bendahara', 'dicairkan'], true) && $ppkUser) {
            $verifications['ppk'] = [$ppkUser->id, true, 'Diverifikasi sesuai oleh PPK.'];
        }
        if (in_array($status, ['menunggu_verifikasi_bendahara', 'dicairkan'], true) && $paUser) {
            $verifications['pa'] = [$paUser->id, true, 'Disahkan oleh Pengguna Anggaran (PA).'];
        }
        if ($status === 'dicairkan' && $bendaharaUser) {
            $verifications['bendahara'] = [$bendaharaUser->id, true, 'Dicairkan oleh Bendahara Pengeluaran.'];
        }

        foreach ($verifications as $tahap => [$uid, $approved, $catatan]) {
            VerifikasiSpj::updateOrCreate(
                ['pengajuan_spj_id' => $spj->id, 'tahap' => $tahap],
                [
                    'user_id' => $uid,
                    'checklist_data' => ['status' => $approved ? 'sesuai' : 'tidak_sesuai'],
                    'catatan' => $catatan,
                    'is_approved' => $approved,
                ]
            );
        }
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
