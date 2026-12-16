<?php

namespace App\Services;

use App\Models\KasusDisiplin;
use App\Models\KasusDisiplinDokumen;
use App\Models\KonsultasiPengaduan;
use App\Models\PembinaanKegiatan;
use App\Models\User;
use Illuminate\Support\Collection;

class DisiplinNotifikasiService
{
    public static function kirimNotifDeteksiAtasan(KasusDisiplin $kasus, string $saranTahap): void
    {
        if (! $kasus->atasanLangsung) {
            return;
        }

        $nama = $kasus->pegawai?->name ?? 'Pegawai';

        PushNotificationService::sendToUsers(
            [$kasus->atasanLangsung],
            "Draf Temuan Disiplin: {$nama}",
            "{$kasus->nomor_register} ({$kasus->jumlah_hari_pelanggaran} hari). {$saranTahap} Batas pengingat 30 hari: " . ($kasus->deadline_perbup_30_hari_at?->format('d/m/Y') ?? '-'),
            [
                'type' => 'pembinaan_disiplin',
                'url' => '/mobile/disiplin/kasus/' . $kasus->id,
                'kasus_id' => (string) $kasus->id,
            ],
            'warning',
            false,
            'pembinaan_disiplin'
        );
    }

    public static function kirimNotifKasusBaru(KasusDisiplin $kasus): void
    {
        $targets = collect([$kasus->pegawai, $kasus->atasanLangsung])->filter();
        $nama = $kasus->pegawai?->name ?? 'Pegawai';
        $batas = $kasus->deadline_klarifikasi_at?->format('d/m/Y') ?? '-';

        PushNotificationService::sendToUsers(
            $targets,
            'Klarifikasi Disiplin ASN',
            "{$kasus->nomor_register} ({$nama}): Tahap klarifikasi dibuka. Batas tanggapan s.d. {$batas}.",
            [
                'type' => 'pembinaan_disiplin',
                'url' => '/mobile/disiplin/kasus/' . $kasus->id,
                'kasus_id' => (string) $kasus->id,
            ],
            'warning',
            false,
            'pembinaan_disiplin'
        );
    }

    public static function kirimSuratPanggilan(KasusDisiplin $kasus, KasusDisiplinDokumen $dokumen): void
    {
        $pegawai = $kasus->pegawai;
        if (! $pegawai) {
            return;
        }

        $label = match ($dokumen->jenis_dokumen) {
            'surat_panggilan_1' => 'Surat Panggilan Pemeriksaan I',
            'surat_panggilan_2' => 'Surat Panggilan Pemeriksaan II',
            default => 'Surat Panggilan Klarifikasi / Pembinaan',
        };

        $tglSurat = $dokumen->tanggal_surat?->format('d/m/Y') ?? now()->format('d/m/Y');

        $recipients = collect([$pegawai, $kasus->pejabatPemeriksa ?? $kasus->atasanLangsung])->filter();

        PushNotificationService::sendToUsers(
            $recipients,
            $label . ' — ' . $kasus->nomor_register,
            "Panggilan {$label} tanggal {$tglSurat} ({$dokumen->nomor_surat}) untuk {$pegawai->name}. Silakan buka SAKTI untuk detail dan berkas PDF.",
            [
                'type' => 'pembinaan_disiplin',
                'url' => '/mobile/disiplin/kasus/' . $kasus->id,
                'kasus_id' => (string) $kasus->id,
                'dokumen_id' => (string) $dokumen->id,
            ],
            'danger',
            false,
            'pembinaan_disiplin'
        );

        $dokumen->forceFill(['notifikasi_terkirim_at' => now()])->saveQuietly();
    }

    public static function kirimNotifDokumenTerbit(KasusDisiplin $kasus, KasusDisiplinDokumen $dokumen, string $judulDokumen): void
    {
        $recipients = collect([
            $kasus->pegawai,
            $kasus->atasanLangsung,
            $kasus->pejabatPemeriksa,
            $kasus->pejabatPenghukum,
        ])->filter();

        if ($dokumen->jenis_dokumen === 'nota_laporan_kadis') {
            $recipients = self::getKadisUsers()->merge([$kasus->atasanLangsung])->filter();
        }

        PushNotificationService::sendToUsers(
            $recipients,
            "{$judulDokumen} Terbit",
            "{$kasus->nomor_register}: {$judulDokumen} telah diproses dan tersedia di SAKTI.",
            [
                'type' => 'pembinaan_disiplin',
                'url' => '/mobile/disiplin/kasus/' . $kasus->id,
                'kasus_id' => (string) $kasus->id,
            ],
            'info',
            false,
            'pembinaan_disiplin'
        );
    }

    public static function kirimNotifKonsultasi(KonsultasiPengaduan $tiket): void
    {
        $penerima = self::getKadisUsers();

        if ($tiket->bidang_id) {
            $kabid = User::query()
                ->where('bidang_id', $tiket->bidang_id)
                ->get()
                ->filter(fn (User $u) => $u->isKepalaBidang());
            $penerima = $penerima->merge($kabid);
        }

        // Lindungi kerahasiaan: terlapor tidak pernah menerima notifikasi pengaduan
        if ($tiket->terlapor_id) {
            $penerima = $penerima->reject(fn (User $u) => (int) $u->id === (int) $tiket->terlapor_id);
        }

        $jadwal = $tiket->jadwal_konsultasi_at
            ? ' Jadwal: ' . $tiket->jadwal_konsultasi_at->format('d/m/Y H:i') . ' WIB.'
            : '';

        $namaPelapor = $tiket->is_rahasia && $tiket->terlapor_id
            ? 'Pelapor Dirahasiakan'
            : ($tiket->pelapor?->name ?? 'Pegawai');

        PushNotificationService::sendToUsers(
            $penerima,
            'Konsultasi / Pengaduan Disiplin Baru',
            "[{$tiket->kode_tiket}] {$tiket->judul} ({$namaPelapor}).{$jadwal}",
            [
                'type' => 'pembinaan_disiplin',
                'url' => '/mobile/disiplin/konsultasi',
                'tiket_id' => (string) $tiket->id,
            ],
            'warning',
            false,
            'pembinaan_disiplin'
        );
    }

    public static function kirimNotifJadwalKegiatan(PembinaanKegiatan $kegiatan): void
    {
        $targets = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->whereIn('status_kepegawaian', ['pns', 'pppk', 'pppk_paruh_waktu'])
            ->get();

        if ($targets->isEmpty()) {
            return;
        }

        $tgl = $kegiatan->tanggal?->format('d/m/Y') ?? '-';
        $jam = $kegiatan->waktu_mulai ? substr((string) $kegiatan->waktu_mulai, 0, 5) . ' WIB' : 'Sesuai jadwal';
        $tempat = $kegiatan->tempat_media ?: 'Kantor Dinas';

        PushNotificationService::sendToUsers(
            $targets,
            'Jadwal Kegiatan Pembinaan ASN',
            "{$kegiatan->judul} — {$tgl} pukul {$jam} di {$tempat}. Silakan lakukan TTD kehadiran saat jadwal dimulai.",
            [
                'type' => 'pembinaan_disiplin',
                'url' => '/mobile/disiplin?tab=kegiatan',
                'kegiatan_id' => (string) $kegiatan->id,
            ],
            'info',
            false,
            'pembinaan_disiplin'
        );
    }

    /**
     * @return Collection<int, User>
     */
    private static function getKadisUsers(): Collection
    {
        return User::query()->role(['pa'])->get();
    }
}
