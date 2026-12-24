<?php

namespace App\Livewire\Mobile\Disiplin;

use App\Models\KasusDisiplin;
use App\Models\KonsultasiPengaduan;
use App\Models\PembinaanKegiatan;
use App\Models\PembinaanKegiatanPeserta;
use App\Models\PembinaanKuisHasil;
use App\Models\PembinaanMateri;
use App\Models\PembinaanMateriBacaan;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use App\Services\DisiplinNotifikasiService;
use App\Services\DisiplinWorkflowService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.mobile', ['title' => 'Pembinaan & Disiplin ASN'])]
class Index extends Component
{
    #[Url]
    public string $tab = 'materi';

    public ?int $kuisMateriId = null;

    /** @var array<int, string> */
    public array $jawabanKuis = [];

    // Form Konsultasi / Pengaduan Rahasia
    public string $jenisTiket = 'konsultasi_disiplin';

    public string $judulTiket = '';

    public string $uraianTiket = '';

    public ?int $terlaporId = null;

    public string $jadwalKonsultasi = '';

    public string $mediaKonsultasi = 'Tatap Muka';

    public bool $isRahasia = true;

    // Form Buat / Edit Kegiatan Pembinaan (untuk Pimpinan/Admin)
    public ?int $editingKegiatanId = null;

    public string $judulKegiatan = '';

    public string $jenisKegiatan = 'briefing_pembekalan';

    public string $tanggalKegiatan = '';

    public string $waktuMulaiKegiatan = '08:00';

    public string $waktuSelesaiKegiatan = '09:30';

    public string $tempatKegiatan = '';

    public ?int $materiKegiatanId = null;

    // Sub-tab & Filter Penjaringan Pelanggaran
    public string $subTabPelanggaran = 'belum';

    // Detail & Pembatalan Penjaringan Absensi
    public ?int $detailRekapUserId = null;

    public ?int $batalRekapUserId = null;

    public string $alasanBatal = '';

    // Filter Penjaringan Pelanggaran
    public string $filterBidangId = '';

    public string $filterJenisAsn = '';

    public string $filterAmbang = '';

    public string $filterStatusTindakLanjut = '';

    public ?string $pesanSukses = null;

    public ?string $pesanError = null;

    public function mount(): void
    {
        abort_unless(PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin'), 403, 'Modul BerAKHLAK & Pembinaan ASN sedang dinonaktifkan oleh Administrator.');

        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || ! $this->bolehAksesTabKasus($user)) {
            if ($this->tab === 'kasus') {
                $this->tab = 'materi';
            }

            return;
        }

        if (request()->boolean('buat_klarifikasi') && request()->filled('pegawai_id')) {
            $this->tab = 'kasus';
            $this->mulaiKlarifikasiDariStatistik((int) request('pegawai_id'));
        }
    }

    public function updatedTab(string $value): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($value === 'kasus' && (! $user || ! $this->bolehAksesTabKasus($user))) {
            $this->tab = 'materi';
        }
    }

    private function bolehAksesTabKasus(User $user): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'superadmin',
            'admin',
            'admin_kepegawaian',
            'pa',
            'kadis',
            'sekretaris',
            'kabid',
            'kepala_bidang',
        ]) || $user->isKepalaBidang() || $user->isSekretaris();
    }

    public function toggleModulBerakhlak(string $key = 'pembinaan_disiplin'): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($aktor->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pengelola_absensi']), 403);

        $allowedKeys = [
            'pembinaan_disiplin',
            'berakhlak_tab_materi',
            'berakhlak_tab_kegiatan',
            'berakhlak_tab_konsultasi',
            'berakhlak_tab_pelanggaran',
        ];
        if (! in_array($key, $allowedKeys, true)) {
            return;
        }

        $current = PengaturanAplikasi::getModulAktifMap();
        $baru = ! ($current[$key] ?? true);
        $current[$key] = $baru;

        PengaturanAplikasi::getPengaturan()->update(['modul_aktif' => $current]);
        $label = match ($key) {
            'berakhlak_tab_materi' => 'Tab Materi',
            'berakhlak_tab_kegiatan' => 'Tab Kegiatan',
            'berakhlak_tab_konsultasi' => 'Tab Konsultasi',
            'berakhlak_tab_pelanggaran' => 'Tab Pelanggaran',
            default => 'Modul BerAKHLAK & Pembinaan ASN',
        };
        $this->pesanSukses = $baru
            ? "{$label} kini AKTIF untuk pegawai."
            : "{$label} kini DINONAKTIFKAN untuk pegawai.";
    }

    public array $selectedKasusIds = [];

    public function simulasiHapus(int $kasusId): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($aktor->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pengelola_absensi']), 403);

        $kasus = KasusDisiplin::find($kasusId);
        if (! $kasus) {
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($kasus): void {
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_status_logs')->where('kasus_disiplin_id', $kasus->id)->delete();
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_dokumens')->where('kasus_disiplin_id', $kasus->id)->delete();
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_temuans')->where('kasus_disiplin_id', $kasus->id)->delete();
            $kasus->delete();
        });

        DisiplinWorkflowService::lupakanCacheJaring((int) ($kasus->tanggal_dugaan_diketahui?->year ?? now()->year), $kasus->bidang_id);

        $this->selectedKasusIds = array_values(array_filter(
            $this->selectedKasusIds,
            fn ($id) => (int) $id !== $kasusId
        ));
        $this->pesanSukses = 'Data pelanggaran berhasil dihapus.';
    }

    public function simulasiHapusTerpilih(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($aktor->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pengelola_absensi']), 403);

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedKasusIds))));
        if ($ids === []) {
            return;
        }

        $kasusList = KasusDisiplin::whereIn('id', $ids)->get();
        if ($kasusList->isEmpty()) {
            $this->selectedKasusIds = [];
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($ids): void {
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_status_logs')->whereIn('kasus_disiplin_id', $ids)->delete();
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_dokumens')->whereIn('kasus_disiplin_id', $ids)->delete();
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_temuans')->whereIn('kasus_disiplin_id', $ids)->delete();
            KasusDisiplin::whereIn('id', $ids)->delete();
        });

        foreach ($kasusList as $ks) {
            DisiplinWorkflowService::lupakanCacheJaring((int) ($ks->tanggal_dugaan_diketahui?->year ?? now()->year), $ks->bidang_id);
        }

        $count = $kasusList->count();
        $this->selectedKasusIds = [];
        $this->pesanSukses = "{$count} data pelanggaran berhasil dihapus.";
    }

    public function simulasiHapusSemua(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($aktor->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pengelola_absensi']), 403);

        $kasusList = KasusDisiplin::all(['id', 'tanggal_dugaan_diketahui', 'bidang_id']);
        if ($kasusList->isEmpty()) {
            return;
        }

        $ids = $kasusList->pluck('id')->all();
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids): void {
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_status_logs')->whereIn('kasus_disiplin_id', $ids)->delete();
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_dokumens')->whereIn('kasus_disiplin_id', $ids)->delete();
            \Illuminate\Support\Facades\DB::table('kasus_disiplin_temuans')->whereIn('kasus_disiplin_id', $ids)->delete();
            KasusDisiplin::whereIn('id', $ids)->delete();
        });

        foreach ($kasusList as $ks) {
            DisiplinWorkflowService::lupakanCacheJaring((int) ($ks->tanggal_dugaan_diketahui?->year ?? now()->year), $ks->bidang_id);
        }

        $count = $kasusList->count();
        $this->selectedKasusIds = [];
        $this->pesanSukses = "Seluruh {$count} data pelanggaran berhasil dihapus.";
    }

    public function bukaDetailRekap(int $userId): void
    {
        $this->reset(['pesanSukses', 'pesanError', 'alasanBatal']);
        $this->detailRekapUserId = $userId;
    }

    public function tutupDetailRekap(): void
    {
        $this->reset(['detailRekapUserId']);
    }

    public function bukaBatalRekap(int $userId): void
    {
        $this->reset(['pesanSukses', 'pesanError', 'alasanBatal']);
        $this->batalRekapUserId = $userId;
    }

    public function tutupBatalRekap(): void
    {
        $this->reset(['batalRekapUserId', 'alasanBatal']);
    }

    public function batalkanDariRekap(int $userId, string $alasan = '', int $totalAlpa = 0): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($this->bolehAksesTabKasus($aktor), 403);

        $alasanFix = trim($alasan !== '' ? $alasan : $this->alasanBatal);
        if (mb_strlen($alasanFix) < 5) {
            $this->pesanError = 'Alasan pembatalan minimal 5 karakter.';

            return;
        }

        $pegawai = User::find($userId);
        if (! $pegawai) {
            $this->pesanError = 'Pegawai tidak ditemukan.';

            return;
        }

        try {
            $kasus = app(DisiplinWorkflowService::class)->batalkanPenjaringan($pegawai, $aktor, $alasanFix, [
                'total_alpa' => $totalAlpa,
                'tahun' => (int) now()->year,
            ]);
            $this->tutupBatalRekap();
            $this->tutupDetailRekap();
            $this->pesanSukses = "Pelanggaran {$pegawai->name} ({$kasus->nomor_register}) dibatalkan.";
        } catch (Throwable $e) {
            $this->pesanError = $e->getMessage();
        }
    }

    public function jalankanDeteksiOtomatis(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($this->bolehAksesTabKasus($aktor), 403);

        $bidangId = $aktor->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'sekretaris']) || $aktor->isSekretaris()
            ? null
            : $aktor->bidang_id;

        try {
            $res = app(DisiplinWorkflowService::class)->deteksiOtomatisPresensiTahunBerjalan($aktor, (int) now()->year, $bidangId);
            $this->pesanSukses = "Deteksi selesai: {$res['dibuat']} draf pelanggaran baru dibuat, {$res['dilewati']} sudah memiliki pelanggaran aktif.";
        } catch (Throwable $e) {
            $this->pesanError = $e->getMessage();
        }
    }

    public function bukaKasusDariRekap(int $userId): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($this->bolehAksesTabKasus($aktor), 403);

        $pegawai = User::find($userId);
        if (! $pegawai) {
            $this->pesanError = 'Pegawai tidak ditemukan.';

            return;
        }

        $wf = app(DisiplinWorkflowService::class);
        $sudahAda = KasusDisiplin::query()
            ->where('user_id', $pegawai->id)
            ->whereNotIn('status_alur', ['pemulihan', 'selesai_pembinaan'])
            ->latest('id')
            ->first();

        if ($sudahAda) {
            $this->redirectRoute('mobile.disiplin.show', $sudahAda);

            return;
        }

        $tahun = (int) now()->year;
        $rekap = collect($wf->jaringAbsensiSemuaBulan($tahun, $pegawai->bidang_id, true))
            ->first(fn (array $r): bool => (int) $r['user']->id === (int) $pegawai->id);

        $totalAlpa = (int) ($rekap['total_alpa'] ?? 0);
        $telatBulanIni = (int) ($rekap['terlambat_bulan_ini'] ?? 0);
        $ringkasBulan = collect($rekap['rincian_bulanan'] ?? [])
            ->filter(fn (array $b): bool => $b['alpa'] > 0)
            ->map(fn (array $b): string => "{$b['nama_bulan']}: {$b['alpa']} alpa")
            ->implode(', ');
        $alpaDates = collect($rekap['rincian_bulanan'] ?? [])
            ->flatMap(fn (array $b): array => $b['tanggal_alpa'] ?? [])
            ->values()
            ->all();

        try {
            $kasus = $wf->buatKasus($pegawai, $aktor, [
                'status_awal' => 'deteksi',
                'sumber_deteksi' => 'otomatis_presensi',
                'dasar_pelanggaran' => $totalAlpa >= 3 ? 'tidak_hadir' : 'terlambat',
                'kategori_dugaan' => $totalAlpa >= 11 ? 'sedang' : 'ringan',
                'tanggal_mulai_pelanggaran' => $alpaDates[0] ?? now()->startOfMonth()->toDateString(),
                'tanggal_akhir_pelanggaran' => ! empty($alpaDates) ? end($alpaDates) : now()->toDateString(),
                'jumlah_hari_pelanggaran' => $totalAlpa > 0 ? $totalAlpa : $telatBulanIni,
                'tanggal_dugaan_diketahui' => now()->toDateString(),
                'sumber_diketahui' => "Penjaringan Absensi Tahun {$tahun} (Per Bulan)",
                'uraian_dugaan' => $totalAlpa >= 3
                    ? "Draf temuan otomatis: tercatat total {$totalAlpa} hari kerja tidak masuk kerja tanpa keterangan sah pada tahun {$tahun} ({$ringkasBulan}) setelah pemutihan."
                    : "Draf temuan otomatis: tercatat {$telatBulanIni} kali keterlambatan pada bulan berjalan.",
            ]);

            $this->redirectRoute('mobile.disiplin.show', $kasus);
        } catch (Throwable $e) {
            $this->pesanError = $e->getMessage();
        }
    }

    public function mulaiKlarifikasiDariStatistik(int $pegawaiId): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User|null $aktor */
        $aktor = Auth::user();
        $pegawai = User::find($pegawaiId);

        if (! $aktor || ! $pegawai) {
            $this->pesanError = 'Pegawai tidak ditemukan.';

            return;
        }

        try {
            $kasus = app(DisiplinWorkflowService::class)->buatKasus($pegawai, $aktor, [
                'sumber_deteksi' => 'otomatis_presensi',
                'dasar_pelanggaran' => 'tidak_hadir',
                'uraian_dugaan' => 'Tindak lanjut perhatian khusus dari Statistik Absensi.',
                'tanggal_dugaan_diketahui' => now()->toDateString(),
                'sumber_diketahui' => 'Statistik Absensi Mobile',
            ]);
            $this->pesanSukses = "Pelanggaran {$kasus->nomor_register} dibuat & notifikasi klarifikasi terkirim.";
        } catch (Throwable $e) {
            $this->pesanError = $e->getMessage();
        }
    }

    public function tandaiSudahDibaca(int $materiId): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        PembinaanMateriBacaan::updateOrCreate(
            ['pembinaan_materi_id' => $materiId, 'user_id' => Auth::id()],
            ['dibaca_at' => now(), 'durasi_detik' => 60]
        );
        $this->pesanSukses = 'Materi ditandai sudah dibaca dan tercatat di profil Anda.';
    }

    public function bukaKuis(int $materiId): void
    {
        $this->kuisMateriId = $materiId;
        $this->jawabanKuis = [];
    }

    public function kirimKuis(): void
    {
        if (! $this->kuisMateriId) {
            return;
        }

        $materi = PembinaanMateri::with('pertanyaans')->find($this->kuisMateriId);
        if (! $materi || $materi->pertanyaans->isEmpty()) {
            return;
        }

        $total = $materi->pertanyaans->count();
        $benar = 0;
        foreach ($materi->pertanyaans as $p) {
            if (($this->jawabanKuis[$p->id] ?? null) === $p->jawaban_benar) {
                $benar++;
            }
        }
        $skor = (int) round(($benar / max(1, $total)) * 100);

        PembinaanKuisHasil::create([
            'pembinaan_materi_id' => $materi->id,
            'user_id' => Auth::id(),
            'jumlah_soal' => $total,
            'jumlah_benar' => $benar,
            'skor' => $skor,
            'lulus' => $skor >= 70,
            'dikerjakan_at' => now(),
        ]);

        $this->kuisMateriId = null;
        $this->jawabanKuis = [];
        $this->pesanSukses = "Kuis selesai! Skor Anda: {$skor}/100.";
    }

    public function absenKegiatan(int $kegiatanId): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        $kg = PembinaanKegiatan::find($kegiatanId);
        if (! $kg) {
            return;
        }

        $sudahMulai = $kg->status === 'berlangsung'
            || ($kg->tanggal && ($kg->tanggal->isPast() || ($kg->tanggal->isToday() && (! $kg->waktu_mulai || now()->format('H:i:s') >= (string) $kg->waktu_mulai))));

        if (! $sudahMulai) {
            $this->pesanError = 'Tanda tangan kehadiran hanya dibuka saat jadwal kegiatan sudah dimulai.';

            return;
        }

        PembinaanKegiatanPeserta::updateOrCreate(
            ['pembinaan_kegiatan_id' => $kegiatanId, 'user_id' => Auth::id()],
            [
                'status_hadir' => 'hadir',
                'waktu_absen' => now(),
                'disetujui_peserta_at' => now(),
            ]
        );
        $this->pesanSukses = 'Tanda tangan kehadiran berhasil dicatat dengan stempel waktu.';
    }

    public function editKegiatan(int $kegiatanId): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $user */
        $user = Auth::user();
        abort_unless($this->bolehKelolaKegiatan($user), 403);

        $kg = PembinaanKegiatan::find($kegiatanId);
        if (! $kg) {
            return;
        }

        $this->editingKegiatanId = $kg->id;
        $this->judulKegiatan = $kg->judul;
        $this->jenisKegiatan = $kg->jenis;
        $this->tanggalKegiatan = $kg->tanggal?->toDateString() ?? '';
        $this->waktuMulaiKegiatan = $kg->waktu_mulai ? substr((string) $kg->waktu_mulai, 0, 5) : '08:00';
        $this->waktuSelesaiKegiatan = $kg->waktu_selesai ? substr((string) $kg->waktu_selesai, 0, 5) : '09:30';
        $this->tempatKegiatan = (string) ($kg->tempat_media ?? '');
        $this->materiKegiatanId = $kg->pembinaan_materi_id;
    }

    public function batalEditKegiatan(): void
    {
        $this->reset(['editingKegiatanId', 'judulKegiatan', 'tempatKegiatan', 'materiKegiatanId', 'tanggalKegiatan']);
        $this->jenisKegiatan = 'briefing_pembekalan';
        $this->waktuMulaiKegiatan = '08:00';
        $this->waktuSelesaiKegiatan = '09:30';
    }

    public function hapusKegiatan(int $kegiatanId): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $user */
        $user = Auth::user();
        abort_unless($this->bolehKelolaKegiatan($user), 403);

        $kg = PembinaanKegiatan::find($kegiatanId);
        if (! $kg) {
            return;
        }

        $kg->pesertas()->delete();
        $kg->buktis()->delete();
        $kg->delete();

        if ($this->editingKegiatanId === $kegiatanId) {
            $this->batalEditKegiatan();
        }

        $this->pesanSukses = 'Kegiatan beserta seluruh data kehadiran peserta berhasil dihapus.';
    }

    public function buatKegiatan(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $user */
        $user = Auth::user();
        abort_unless($this->bolehKelolaKegiatan($user), 403);

        $this->validate([
            'judulKegiatan' => 'required|string|max:200',
            'tanggalKegiatan' => 'required|date',
        ]);

        $payload = [
            'judul' => $this->judulKegiatan,
            'jenis' => $this->jenisKegiatan,
            'tanggal' => $this->tanggalKegiatan,
            'waktu_mulai' => $this->waktuMulaiKegiatan ?: null,
            'waktu_selesai' => $this->waktuSelesaiKegiatan ?: null,
            'tempat_media' => $this->tempatKegiatan ?: 'Kantor Dinas',
            'pembinaan_materi_id' => $this->materiKegiatanId,
        ];

        if ($this->editingKegiatanId) {
            PembinaanKegiatan::whereKey($this->editingKegiatanId)->update($payload);
            $this->batalEditKegiatan();
            $this->pesanSukses = 'Jadwal kegiatan berhasil diperbarui.';

            return;
        }

        $kegiatan = PembinaanKegiatan::create(array_merge($payload, [
            'bidang_id' => $user->bidang_id,
            'pembina_id' => $user->id,
            'status' => 'terjadwal',
            'created_by' => $user->id,
        ]));

        DisiplinNotifikasiService::kirimNotifJadwalKegiatan($kegiatan);

        $this->batalEditKegiatan();
        $this->pesanSukses = 'Jadwal kegiatan disimpan & notifikasi dikirim ke seluruh ASN.';
    }

    private function bolehKelolaKegiatan(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'sekretaris'])
            || $user->isKepalaBidang()
            || $user->isSekretaris();
    }

    public function kirimKonsultasi(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        $this->validate([
            'jenisTiket' => 'required|in:konsultasi_disiplin,pengaduan_pelanggaran',
            'judulTiket' => 'required|string|max:200',
            'uraianTiket' => 'required|string|min:10',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $urutan = KonsultasiPengaduan::whereYear('created_at', now()->year)->count() + 1;
        $kode = sprintf('KNS-%s-%03d', now()->format('Ym'), $urutan);

        $tiket = KonsultasiPengaduan::create([
            'kode_tiket' => $kode,
            'pelapor_id' => $user->id,
            'terlapor_id' => $this->jenisTiket === 'pengaduan_pelanggaran' ? $this->terlaporId : null,
            'bidang_id' => $user->bidang_id,
            'jenis' => $this->jenisTiket,
            'is_rahasia' => $this->isRahasia,
            'judul' => $this->judulTiket,
            'uraian' => $this->uraianTiket,
            'jadwal_konsultasi_at' => filled($this->jadwalKonsultasi) ? $this->jadwalKonsultasi : null,
            'media_konsultasi' => $this->mediaKonsultasi,
            'status' => 'masuk',
        ]);

        DisiplinNotifikasiService::kirimNotifKonsultasi($tiket);

        $this->reset(['judulTiket', 'uraianTiket', 'terlaporId', 'jadwalKonsultasi']);
        $this->pesanSukses = "Tiket {$kode} berhasil dikirim dan notifikasi telah diteruskan ke Kepala Bidang/Pimpinan.";
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();

        $materis = collect();
        $kegiatans = collect();
        $historiSaya = collect();
        $kasusList = collect();
        $rekapanBerkasus = [];
        $bidangOptions = collect();
        $aksesSemuaBidang = false;
        $tikets = collect();
        $daftarPegawai = collect();
        $isSuperAdmin = $user->hasAnyRole(['super_admin', 'superadmin']);
        $tabStatus = [
            'materi' => PengaturanAplikasi::isModuleEnabled('berakhlak_tab_materi'),
            'kegiatan' => PengaturanAplikasi::isModuleEnabled('berakhlak_tab_kegiatan'),
            'konsultasi' => PengaturanAplikasi::isModuleEnabled('berakhlak_tab_konsultasi'),
            'kasus' => PengaturanAplikasi::isModuleEnabled('berakhlak_tab_pelanggaran'),
        ];

        $bolehTabKasus = $this->bolehAksesTabKasus($user) && $tabStatus['kasus'];
        $tabTersedia = array_filter([
            'materi' => $tabStatus['materi'],
            'kegiatan' => $tabStatus['kegiatan'],
            'konsultasi' => $tabStatus['konsultasi'],
            'kasus' => $bolehTabKasus,
        ]);

        if (! ($tabTersedia[$this->tab] ?? false)) {
            $this->tab = (string) (array_key_first($tabTersedia) ?? 'materi');
        }

        if ($this->tab === 'materi') {
            $materis = PembinaanMateri::query()
                ->where('is_aktif', true)
                ->with([
                    'pertanyaans',
                    'bacaans' => fn ($q) => $q->where('user_id', $user->id),
                    'kuisHasils' => fn ($q) => $q->where('user_id', $user->id)->latest('id'),
                ])
                ->orderBy('urutan')
                ->get();
        } elseif ($this->tab === 'kegiatan') {
            $kegiatans = PembinaanKegiatan::query()
                ->with(['pembina:id,name', 'materi:id,judul', 'pesertas.user:id,name'])
                ->latest('tanggal')
                ->limit(25)
                ->get();

            $historiSaya = PembinaanKegiatanPeserta::query()
                ->with('kegiatan:id,judul,tanggal,waktu_mulai,tempat_media')
                ->where('user_id', $user->id)
                ->latest('waktu_absen')
                ->limit(20)
                ->get();

            if ($this->bolehKelolaKegiatan($user)) {
                $materis = PembinaanMateri::query()
                    ->where('is_aktif', true)
                    ->orderBy('urutan')
                    ->get(['id', 'kode_modul', 'judul']);
            }
        } elseif ($this->tab === 'konsultasi') {
            $tiketQuery = KonsultasiPengaduan::query()->with(['pelapor:id,name', 'penangan:id,name'])->latest('id');
            $tiketQuery->where(function ($q) use ($user): void {
                $q->whereNull('terlapor_id')->orWhere('terlapor_id', '!=', $user->id);
            });
            if (! $user->hasAnyRole(['super_admin', 'superadmin', 'admin_kepegawaian', 'pa'])) {
                $tiketQuery->where(function ($q) use ($user): void {
                    $q->where('pelapor_id', $user->id);
                    if ($user->isKepalaBidang() && $user->bidang_id) {
                        $q->orWhere('bidang_id', $user->bidang_id);
                    }
                });
            }
            $tikets = $tiketQuery->limit(25)->get();

            if ($this->jenisTiket === 'pengaduan_pelanggaran') {
                $daftarPegawai = User::query()
                    ->bukanSuperAdmin()
                    ->where('aktif', true)
                    ->where('id', '!=', $user->id)
                    ->orderBy('name')
                    ->get(['id', 'name']);
            }
        } elseif ($this->tab === 'kasus' && $bolehTabKasus) {
            $kasusQuery = KasusDisiplin::query()->with(['pegawai:id,name,nip', 'atasanLangsung:id,name'])->latest('id');
            $aksesSemuaBidang = $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pa', 'kadis', 'sekretaris']) || $user->isSekretaris();
            if (! $aksesSemuaBidang) {
                $kasusQuery->where(function ($q) use ($user): void {
                    $q->where('user_id', $user->id)
                        ->orWhere('atasan_langsung_id', $user->id)
                        ->orWhere('pejabat_pemeriksa_id', $user->id)
                        ->orWhere('pejabat_penghukum_id', $user->id);
                    if ($user->isKepalaBidang() && $user->bidang_id) {
                        $q->orWhere('bidang_id', $user->bidang_id);
                    }
                });
            }
            $kasusList = $kasusQuery->limit(30)->get();

            $rekapanSemua = app(DisiplinWorkflowService::class)->jaringAbsensiSemuaBulan(
                (int) now()->year,
                $aksesSemuaBidang ? ($this->filterBidangId !== '' ? (int) $this->filterBidangId : null) : $user->bidang_id,
                true
            );

            $rekapanBerkasus = collect($rekapanSemua)
                ->when($this->filterJenisAsn !== '', fn ($c) => $c->where('jenis_asn', $this->filterJenisAsn))
                ->when($this->filterAmbang === 'perlu_verifikasi', fn ($c) => $c->where('perlu_verifikasi', true))
                ->when(in_array($this->filterAmbang, ['berat', 'sedang', 'ringan', 'paruh_waktu'], true), fn ($c) => $c->where('ambang_tingkat', $this->filterAmbang))
                ->when($this->filterStatusTindakLanjut !== '', fn ($c) => $c->where('status_tindak_lanjut', $this->filterStatusTindakLanjut))
                ->values()
                ->all();

            if ($aksesSemuaBidang) {
                $bidangOptions = \App\Models\Bidang::query()->orderBy('nama')->get(['id', 'nama']);
            }

            if ($user->hasAnyRole(['super_admin', 'superadmin'])) {
                $daftarPegawai = User::query()
                    ->bukanSuperAdmin()
                    ->where('aktif', true)
                    ->whereIn('status_kepegawaian', ['pns', 'pppk', 'pppk_paruh_waktu'])
                    ->orderBy('name')
                    ->get(['id', 'name', 'status_kepegawaian']);
            }
        }

        $detailRekap = $this->detailRekapUserId
            ? collect($rekapanBerkasus)->first(fn (array $r): bool => (int) $r['user']->id === (int) $this->detailRekapUserId)
            : null;
        $batalRekap = $this->batalRekapUserId
            ? collect($rekapanBerkasus)->first(fn (array $r): bool => (int) $r['user']->id === (int) $this->batalRekapUserId)
            : null;

        $modulBerakhlakAktif = PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin');

        return view('livewire.mobile.disiplin.index', compact('user', 'materis', 'kegiatans', 'historiSaya', 'kasusList', 'tikets', 'daftarPegawai', 'bolehTabKasus', 'rekapanBerkasus', 'detailRekap', 'batalRekap', 'bidangOptions', 'aksesSemuaBidang', 'modulBerakhlakAktif', 'tabStatus', 'tabTersedia', 'isSuperAdmin'));
    }
}
