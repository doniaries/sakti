<?php

namespace App\Services\Spj;

use App\Models\PengajuanSpj;
use App\Models\RiwayatStatusSpj;
use App\Models\VerifikasiSpj;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SpjWorkflowService
{
    /**
     * Transisi status SPJ dengan database transaction & pencatatan audit log
     */
    public function transition(
        PengajuanSpj $spj,
        string $nextStatus,
        ?string $catatan = null,
        ?string $peran = null,
        ?array $checklist = null
    ): bool {
        return DB::transaction(function () use ($spj, $nextStatus, $catatan, $peran, $checklist) {
            $user = Auth::user();
            $prevStatus = $spj->status;

            // Update status dan snapshot pejabat yang mengeksekusi
            $updateData = ['status' => $nextStatus];
            
            if ($catatan) {
                $updateData['catatan_revisi'] = $catatan;
            }

            if ($user) {
                if (in_array($nextStatus, ['menunggu_realisasi', 'menunggu_verifikasi_ppk'], true)) {
                    $updateData['pptk_user_id'] = $user->id;
                } elseif ($peran === 'ppk' || in_array($prevStatus, ['menunggu_verifikasi_ppk', 'revisi_ppk'], true) || $nextStatus === 'menunggu_persetujuan_pa') {
                    $updateData['ppk_user_id'] = $user->id;
                } elseif ($nextStatus === 'menunggu_verifikasi_bendahara') {
                    $updateData['pa_user_id'] = $user->id;
                } elseif ($nextStatus === 'dicairkan') {
                    $updateData['bendahara_user_id'] = $user->id;
                    if ($nextStatus === 'dicairkan') {
                        $updateData['tanggal_dicairkan'] = now()->toDateString();

                        // Otomatis Catat Realisasi Belanja & Pengurangan Sisa Pagu RKA
                        foreach ($spj->details as $detail) {
                            if ($detail->rincian_anggaran_belanja_id) {
                                $rka = \App\Models\RincianAnggaranBelanja::find($detail->rincian_anggaran_belanja_id);
                                if ($rka) {
                                    $qty = (float) ($detail->kuantitas_realisasi ?? $detail->kuantitas);
                                    $subtotal = (float) ($detail->subtotal_realisasi ?? $detail->subtotal);
                                    $rka->increment('volume_realisasi', $qty);
                                    $rka->increment('nilai_realisasi', $subtotal);
                                }
                            }

                            if ($detail->master_barang_id && $spj->bidang_id) {
                                $qty = (float) ($detail->kuantitas_realisasi ?? $detail->kuantitas);
                                $harga = (float) ($detail->harga_realisasi ?? $detail->harga_satuan);
                                $subtotal = (float) ($detail->subtotal_realisasi ?? $detail->subtotal);

                                $stok = \App\Models\StokBarang::firstOrCreate(
                                    ['bidang_id' => $spj->bidang_id, 'master_barang_id' => $detail->master_barang_id],
                                    ['stok_tersedia' => 0]
                                );
                                $stok->increment('stok_tersedia', (int) $qty);

                                \App\Models\TransaksiBarang::create([
                                    'bidang_id' => $spj->bidang_id,
                                    'master_barang_id' => $detail->master_barang_id,
                                    'jenis_transaksi' => 'masuk',
                                    'jumlah' => (int) $qty,
                                    'harga_satuan' => $harga,
                                    'nilai_barang' => $subtotal,
                                    'tanggal_transaksi' => now()->toDateString(),
                                    'keterangan' => "Realisasi SPJ {$spj->nomor_pengajuan}",
                                    'created_by' => $user?->id ?? $spj->user_id,
                                ]);
                            }
                        }
                    }
                }
            }

            $spj->update($updateData);

            // Simpan audit trail
            RiwayatStatusSpj::create([
                'pengajuan_spj_id' => $spj->id,
                'status_sebelumnya' => $prevStatus,
                'status_berikutnya' => $nextStatus,
                'user_id' => $user?->id ?? $spj->user_id,
                'peran_saat_tindakan' => $peran,
                'catatan' => $catatan,
                'created_at' => now(),
            ]);

            // Kirim notifikasi ke user pengaju saat SPJ dikembalikan untuk diperbaiki
            if (in_array($nextStatus, ['revisi_pptk', 'draft'], true) && $prevStatus !== 'draft' && $spj->user) {
                \Filament\Notifications\Notification::make()
                    ->title("SPJ {$spj->nomor_pengajuan} Dikembalikan")
                    ->body($catatan ?: 'Berkas SPJ dikembalikan untuk diperbaiki.')
                    ->warning()
                    ->sendToDatabase($spj->user);
            }

            // Simpan checklist verifikasi jika disertakan
            if ($checklist && $peran && $user) {
                VerifikasiSpj::create([
                    'pengajuan_spj_id' => $spj->id,
                    'tahap' => strtolower($peran),
                    'user_id' => $user->id,
                    'checklist_data' => $checklist,
                    'catatan' => $catatan,
                    'is_approved' => !str_contains($nextStatus, 'revisi') && $nextStatus !== 'ditolak',
                ]);
            }

            return true;
        });
    }

    /**
     * Konversi angka nominal rupiah ke teks terbilang bahasa Indonesia (Title Case / Huruf Awal Besar)
     */
    public static function terbilang(float|int $nilai): string
    {
        if ($nilai == 0) {
            return 'Nol Rupiah';
        }

        $hasil = trim(preg_replace('/\s+/', ' ', self::bilang($nilai)));

        return ucwords(strtolower($hasil)) . ' Rupiah';
    }

    /**
     * Helper rekursif konversi angka ke kata tanpa akhiran Rupiah
     */
    private static function bilang(float|int $nilai): string
    {
        $nilai = abs($nilai);
        $huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($nilai < 12) {
            return ' ' . $huruf[(int) $nilai];
        } elseif ($nilai < 20) {
            return self::bilang($nilai - 10) . ' Belas';
        } elseif ($nilai < 100) {
            return self::bilang((int) ($nilai / 10)) . ' Puluh' . self::bilang($nilai % 10);
        } elseif ($nilai < 200) {
            return ' Seratus' . self::bilang($nilai - 100);
        } elseif ($nilai < 1000) {
            return self::bilang((int) ($nilai / 100)) . ' Ratus' . self::bilang($nilai % 100);
        } elseif ($nilai < 2000) {
            return ' Seribu' . self::bilang($nilai - 1000);
        } elseif ($nilai < 1000000) {
            return self::bilang((int) ($nilai / 1000)) . ' Ribu' . self::bilang($nilai % 1000);
        } elseif ($nilai < 1000000000) {
            return self::bilang((int) ($nilai / 1000000)) . ' Juta' . self::bilang($nilai % 1000000);
        } elseif ($nilai < 1000000000000) {
            return self::bilang((int) ($nilai / 1000000000)) . ' Milyar' . self::bilang(fmod($nilai, 1000000000));
        } elseif ($nilai < 1000000000000000) {
            return self::bilang((int) ($nilai / 1000000000000)) . ' Triliun' . self::bilang(fmod($nilai, 1000000000000));
        }

        return '';
    }
}

