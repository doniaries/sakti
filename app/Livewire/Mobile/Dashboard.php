<?php

namespace App\Livewire\Mobile;

use App\Models\AbsensiHarian;
use App\Models\Lhk;
use App\Models\User;
use App\Services\AttendancePunchService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.mobile')]
#[Title('Dashboard - Absensi LHK Mobile')]
class Dashboard extends Component
{
    use WithFileUploads;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public mixed $new_avatar = null;

    /**
     * Upload dan ganti foto profil langsung dari dashboard
     * Otomatis membersihkan foto lama dari storage agar server tidak penuh
     */
    public function updatedNewAvatar()
    {
        $this->validate([
            'new_avatar' => 'required|image|dimensions:min_width=200,min_height=200|max:5120',
        ], [
            'new_avatar.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
            'new_avatar.dimensions' => 'Resolusi foto terlalu kecil (minimal 200x200 piksel) agar tidak pecah.',
            'new_avatar.max' => 'Ukuran foto maksimal 5MB.',
        ]);

        /** @var User $freshUser */
        $freshUser = User::findOrFail(Auth::id());

        $oldAvatar = $freshUser->avatar_url;
        if (!empty($oldAvatar) && Storage::disk('public')->exists($oldAvatar)) {
            Storage::disk('public')->delete($oldAvatar);
        }

        $path = $this->new_avatar->store('avatars', 'public');
        $freshUser->update(['avatar_url' => $path]);
        $this->new_avatar = null;

        $this->dispatch('avatar-updated');
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Foto Profil Berhasil Diganti!',
            'message' => 'Foto profil terbaru telah disimpan dan file lama telah dihapus dari server.',
        ]);
    }

    public function saveCroppedAvatar(string $dataUrl): void
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUrl, $matches)) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Format Tidak Valid',
                'message' => 'Gambar hasil crop tidak valid.',
            ]);
            return;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Gagal Menyimpan',
                'message' => 'Ukuran foto terlalu besar (maks. 5MB).',
            ]);
            return;
        }

        /** @var User $freshUser */
        $freshUser = User::findOrFail(Auth::id());
        $oldAvatar = $freshUser->avatar_url;
        if (! empty($oldAvatar) && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldAvatar)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldAvatar);
        }

        $path = 'avatars/' . \Illuminate\Support\Str::random(40) . '.jpg';
        \Illuminate\Support\Facades\Storage::disk('public')->put($path, $binary);
        $freshUser->update(['avatar_url' => $path]);

        $this->dispatch('avatar-updated');
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Foto Profil Berhasil Diganti!',
            'message' => 'Foto profil terbaru telah disimpan dan file lama telah dihapus dari server.',
        ]);
    }

    /**
     * Ambil presensi masuk atau pulang langsung dari kartu dashboard
     */
    #[On('trigger-punch')]
    public function ambilAbsen(string $jenis = 'auto', $lat = null, $lng = null)
    {
        /** @var User $user */
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $result = AttendancePunchService::punch(
            $user,
            $jenis,
            $lat !== null ? (float) $lat : null,
            $lng !== null ? (float) $lng : null
        );

        $this->dispatch('notify', [
            'type' => $result['type'] ?? ($result['success'] ? 'success' : 'error'),
            'title' => $result['title'] ?? 'Presensi Kehadiran',
            'message' => $result['message'] ?? '',
        ]);
    }

    public function logout()
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('mobile.login');
    }

    public function markNotificationAsRead(string $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $user->notifications()->where('id', $id)->delete();
        $this->dispatch('notif-count-updated', count: $user->unreadNotifications()->count());
    }

    public function deleteNotification(string $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $user->notifications()->where('id', $id)->delete();
        $this->dispatch('notif-count-updated', count: $user->unreadNotifications()->count());
    }

    public function konfirmasiSuratTugas(int $suratTugasId, string $status, string $notifId, ?string $catatan = null): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! in_array($status, ['hadir', 'berhalangan'], true)) {
            return;
        }

        $surat = \App\Models\SuratTugas::find($suratTugasId);
        if (! $surat) {
            return;
        }

        $cleanCatatan = $status === 'berhalangan' ? $catatan : null;

        if ($surat->pegawais()->where('users.id', $user->id)->exists()) {
            $surat->pegawais()->updateExistingPivot($user->id, [
                'status_kehadiran' => $status,
                'catatan_kehadiran' => $cleanCatatan,
                'dikonfirmasi_at' => now(),
                'dibaca_at' => now(),
            ]);
        } else {
            $surat->pegawais()->syncWithoutDetaching([
                $user->id => [
                    'status_kehadiran' => $status,
                    'catatan_kehadiran' => $cleanCatatan,
                    'dikonfirmasi_at' => now(),
                    'dibaca_at' => now(),
                ],
            ]);
        }

        $surat->kirimNotifikasiKehadiran($user, $status, $cleanCatatan);
        if (filled($notifId)) {
            $this->markNotificationAsRead($notifId);
        }
        $this->dispatch('toast', message: 'Konfirmasi Hadir berhasil disimpan.');
        $this->dispatch('konfirmasi-hadir-sukses');
    }

    public function simpanLaporanSuratTugas(int $suratTugasId, string $ringkasan, ?string $link = null): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || blank(trim($ringkasan))) {
            return;
        }

        $surat = \App\Models\SuratTugas::find($suratTugasId);
        if (! $surat || ! $surat->pegawais()->where('users.id', $user->id)->exists()) {
            return;
        }

        \App\Models\LaporanSuratTugas::create([
            'surat_tugas_id' => $surat->id,
            'user_id' => $user->id,
            'ringkasan_kegiatan' => trim($ringkasan),
            'link_dokumentasi' => filled($link) ? trim($link) : null,
            'dilaporkan_at' => now(),
        ]);

        $this->dispatch('toast', message: 'Laporan kegiatan berhasil dikirim.');
    }

    public function ingatkanPegawai(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->canRemindPegawai()) {
            return;
        }

        $count = User::ingatkanPegawaiBelumLengkap();

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => $count > 0
                ? "Pengingat dikirim ke {$count} pegawai."
                : 'Semua pegawai sudah melengkapi data.',
        ]);
    }

    public function markAllNotificationsAsRead(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $user->unreadNotifications()->update(['read_at' => now()]);
        $this->dispatch('notif-count-updated', count: 0);
    }

    public function clearAllNotifications(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $user->notifications()->delete();
        $this->dispatch('notif-count-updated', count: 0);
    }

    public function clearGlobalNotifications(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
            return;
        }

        $deleted = \App\Services\PushNotificationService::deleteTestNotifications();
        $this->dispatch('notif-count-updated', count: $user->unreadNotifications()->count());
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Tes Notifikasi Dihapus',
            'message' => $deleted > 0
                ? "{$deleted} notifikasi tes berhasil dihapus dari server. Notifikasi transaksi tetap aman."
                : 'Tidak ada notifikasi tes tersimpan di server.',
        ]);
    }

    public function toggleSimulasi(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'superadmin'])) {
            return;
        }

        $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
        $next = ! (bool) ($pengaturan->mode_simulasi ?? false);
        \App\Models\PengaturanAplikasi::first()?->update(['mode_simulasi' => $next]);
        session(['mode_simulasi_absensi' => $next]);

        $this->dispatch('mode-simulasi-updated', active: $next);
        $this->dispatch('notify', [
            'type' => $next ? 'success' : 'info',
            'title' => 'Mode Simulasi ' . ($next ? 'Aktif' : 'Nonaktif'),
            'message' => $next
                ? 'Mode simulasi aktif khusus Superadmin. Data simulasi tidak akan masuk laporan cetak.'
                : 'Mode simulasi dinonaktifkan.',
        ]);
    }

    public string $kadisAbsenTanggal = '';

    public string $riwayatSemuaTanggal = '';
    public bool $showAbsenCepatModal = false;
    public ?int $absenUserId = null;
    public string $absenUserName = '';
    public string $absenTanggal = '';
    public string $absenJamMasuk = '07:25';
    public string $absenJamPulang = '16:05';
    public string $absenTipe = 'masuk';
    public string $absenStatus = 'hadir';

    public function mount(): void
    {
        $this->riwayatSemuaTanggal = now()->toDateString();
    }

    public function openAbsenCepat(int $userId, string $userName): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $canAll = $user?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']) ?? false;
        $isAjudan = $user ? $this->isAjudanUser($user) : false;

        abort_unless($user && ($canAll || $isAjudan), 403);

        $target = User::with(['roles:id,name', 'jabatan:id,nama'])->findOrFail($userId);

        if (! $canAll) {
            $isTargetKadis = $target->hasRole('pa')
                || str_contains(strtolower((string) ($target->jabatan?->nama ?? '')), 'kepala dinas');
            abort_unless($isTargetKadis, 403);
        }

        $tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->riwayatSemuaTanggal)
            ? $this->riwayatSemuaTanggal
            : now()->toDateString();

        $existing = AbsensiHarian::query()
            ->where('user_id', $target->id)
            ->whereDate('tanggal', $tanggal)
            ->first();

        $this->absenUserId = $target->id;
        $this->absenUserName = $userName;
        $this->absenTanggal = $tanggal;
        $this->absenTipe = ($existing?->jam_masuk && ! $existing?->jam_pulang) ? 'pulang' : 'masuk';
        $this->absenJamMasuk = $existing?->jam_masuk ? substr((string) $existing->jam_masuk, 0, 5) : '07:25';
        $this->absenJamPulang = $existing?->jam_pulang ? substr((string) $existing->jam_pulang, 0, 5) : '16:05';
        $rawStatus = $existing?->status instanceof \BackedEnum ? (string) $existing->status->value : (string) ($existing?->status ?? 'hadir');
        $this->absenStatus = in_array($rawStatus, ['hadir', 'terlambat', 'dinas_luar'], true) ? $rawStatus : 'hadir';
        $this->showAbsenCepatModal = true;
    }

    public function saveAbsenCepat(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $canAll = $user?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']) ?? false;
        $isAjudan = $user ? $this->isAjudanUser($user) : false;

        abort_unless($user && ($canAll || $isAjudan), 403);

        if (! $this->absenUserId || $this->absenTanggal === '') {
            return;
        }

        $target = User::with(['roles:id,name', 'jabatan:id,nama'])->findOrFail($this->absenUserId);

        if (! $canAll) {
            $isTargetKadis = $target->hasRole('pa')
                || str_contains(strtolower((string) ($target->jabatan?->nama ?? '')), 'kepala dinas');
            abort_unless($isTargetKadis, 403);
        }

        $payload = [
            'status' => $this->absenStatus ?: 'hadir',
            'keterangan' => 'Absen Cepat Pimpinan oleh ' . $user->name,
        ];

        if ($this->absenTipe === 'pulang') {
            $payload['jam_pulang'] = $this->absenJamPulang ?: null;
        } else {
            $payload['jam_masuk'] = $this->absenJamMasuk ?: null;
        }

        AbsensiHarian::updateOrCreate(
            ['user_id' => $target->id, 'tanggal' => $this->absenTanggal],
            $payload
        );

        $this->showAbsenCepatModal = false;
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Absen Tersimpan',
            'message' => "Absensi {$this->absenUserName} tanggal {$this->absenTanggal} berhasil diperbarui.",
        ]);
    }

    public function absenCepatPegawai(int $userId, string $tipe = 'masuk'): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $canAll = $user?->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pengelola_absensi']) ?? false;
        $isAjudan = $user ? $this->isAjudanUser($user) : false;

        abort_unless($user && ($canAll || $isAjudan), 403);

        $target = User::with(['roles:id,name', 'jabatan:id,nama'])->findOrFail($userId);

        if (! $canAll) {
            $isTargetKadis = $target->hasRole('pa')
                || str_contains(strtolower((string) ($target->jabatan?->nama ?? '')), 'kepala dinas');
            abort_unless($isTargetKadis, 403);
        }

        $tanggal = now()->toDateString();
        $payload = $tipe === 'pulang'
            ? [
                'jam_pulang' => now()->format('H:i:s'),
                'keterangan' => 'Isi absen cepat (Pulang) oleh ' . $user->name,
            ]
            : [
                'jam_masuk' => now()->format('H:i:s'),
                'status' => 'hadir',
                'keterangan' => 'Isi absen cepat oleh ' . $user->name,
            ];

        AbsensiHarian::updateOrCreate(
            ['user_id' => $target->id, 'tanggal' => $tanggal],
            $payload
        );

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Isi Absen Cepat',
            'message' => "{$target->name}: Absen cepat berhasil disimpan.",
        ]);
    }

    public function absenCepatKadis(string $tipe = 'masuk'): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || (! $this->isAjudanUser($user) && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin']))) {
            abort(403);
        }

        $kadis = User::query()
            ->where('aktif', true)
            ->where(function ($q) {
                $q->whereHas('roles', fn ($r) => $r->where('name', 'pa'))
                    ->orWhereHas('jabatan', fn ($j) => $j->where('nama', 'like', '%Kepala Dinas%'));
            })
            ->first();

        if (! $kadis) {
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Tidak Ditemukan', 'message' => 'Data Kepala Dinas tidak ditemukan.']);
            return;
        }

        $tanggal = $this->kadisAbsenTanggal ?: now()->format('Y-m-d');
        if ($tanggal === now()->format('Y-m-d')) {
            $result = \App\Services\AttendancePunchService::punch($kadis, $tipe, null, null, true, 'Absen cepat oleh Ajudan: ' . $user->name);
            $msg = $result['message'] ?? 'Proses selesai.';
            $ok = (bool) ($result['success'] ?? false);
        } else {
            $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
            $lat = (float) ($pengaturan->latitude_kantor ?? -0.69752300);
            $lng = (float) ($pengaturan->longitude_kantor ?? 100.98547200);
            $payload = ['status' => 'hadir', 'is_absen_mobile' => true];
            if ($tipe === 'masuk') {
                $payload['jam_masuk'] = '07:25:00';
                $payload['latitude_masuk'] = $lat;
                $payload['longitude_masuk'] = $lng;
            } else {
                $payload['jam_pulang'] = '16:05:00';
                $payload['latitude_pulang'] = $lat;
                $payload['longitude_pulang'] = $lng;
            }
            \App\Models\AbsensiHarian::updateOrCreate(['user_id' => $kadis->id, 'tanggal' => $tanggal], $payload);
            $ok = true;
            $msg = "Absen {$tipe} Kepala Dinas tanggal " . Carbon::parse($tanggal)->format('d/m/Y') . ' berhasil disimpan.';
        }

        $this->dispatch('notify', [
            'type' => $ok ? 'success' : 'error',
            'title' => 'Absen Cepat Kepala Dinas',
            'message' => $msg,
        ]);
    }

    private function isAjudanUser(?User $user): bool
    {
        return $user?->isAjudan() ?? false;
    }

    public function render()
    {
        /** @var User $user */
        $user = User::with(['jabatan', 'bidang', 'atasan', 'jadwalKerja'])->find(Auth::id()) ?? Auth::user();
        $today = Carbon::today();

        $kadisAbsenInfo = null;
        if ($this->isAjudanUser($user)) {
            $kadisUser = User::query()
                ->where('aktif', true)
                ->where(function ($q) {
                    $q->whereHas('roles', fn ($r) => $r->where('name', 'pa'))
                        ->orWhereHas('jabatan', fn ($j) => $j->where('nama', 'like', '%Kepala Dinas%'));
                })
                ->first(['id', 'name']);
            if ($kadisUser) {
                $tglKadis = $this->kadisAbsenTanggal ?: now()->format('Y-m-d');
                $absenKadis = \App\Models\AbsensiHarian::where('user_id', $kadisUser->id)
                    ->whereDate('tanggal', $tglKadis)
                    ->first(['jam_masuk', 'jam_pulang']);
                $kadisAbsenInfo = [
                    'nama' => $kadisUser->name,
                    'jam_masuk' => $absenKadis?->jam_masuk ? substr((string) $absenKadis->jam_masuk, 0, 5) : '--:--',
                    'jam_pulang' => $absenKadis?->jam_pulang ? substr((string) $absenKadis->jam_pulang, 0, 5) : '--:--',
                ];
            }
        }

        $todayStr = $today->format('Y-m-d');
        $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
        $modeSimulasi = (bool) ($pengaturan->mode_simulasi || session('mode_simulasi_absensi', false));
        $virtualData = (! $user->isPegawaiWajibAbsen() && $modeSimulasi)
            ? session("simulasi_absen_{$user->id}_{$todayStr}")
            : null;

        // Data hari ini
        $absensiHariIni = $virtualData
            ? new AbsensiHarian($virtualData)
            : AbsensiHarian::where('user_id', $user->id)
            ->where('tanggal', $todayStr)
            ->first();
        $infoLiburHariIni = \Illuminate\Support\Facades\Cache::remember(
            "dashboard_hari_libur_{$todayStr}",
            600,
            fn () => \App\Models\HariLibur::getInfoHariLibur($todayStr)
        );
        $hariLiburHariIni = $infoLiburHariIni['record'];

        $sudahMasuk = $absensiHariIni && !empty($absensiHariIni->jam_masuk);
        $sudahPulang = $absensiHariIni && !empty($absensiHariIni->jam_pulang);

        // Parameter Jadwal Kerja & Batas Waktu
        $jadwal = $user->getJadwalKerja() ?? \App\Models\JadwalKerja::getDefault();
        $bukaMasuk = $jadwal ? substr($jadwal->buka_absen_masuk, 0, 5) : '06:00';
        $tutupMasuk = $jadwal ? substr($jadwal->tutup_absen_masuk, 0, 5) : '09:00';
        $jamPulangResmi = $jadwal ? $jadwal->getJamPulangHari($today->format('Y-m-d')) : '16:00';
        $tutupPulang = $jadwal ? substr($jadwal->tutup_absen_pulang, 0, 5) : '23:59';
        $nowTime = ($modeSimulasi && ! empty($pengaturan->simulasi_jam_aktif))
            ? substr($pengaturan->simulasi_jam_aktif, 0, 5)
            : Carbon::now()->format('H:i');

        $isAdmin = $user->hasAnyRole(['super_admin', 'admin']);
        $belumBukaMasuk = (! $modeSimulasi && $nowTime < $bukaMasuk);
        $lewatBatasMasuk = (! $modeSimulasi && ! $sudahMasuk && $nowTime > $tutupMasuk);
        $belumJamPulang = (! $modeSimulasi && $nowTime < $jamPulangResmi);
        $lewatBatasPulang = (! $modeSimulasi && $sudahMasuk && ! $sudahPulang && $nowTime > $tutupPulang);

        $riwayat7Hari = \Illuminate\Support\Facades\Cache::remember(
            "dashboard_user_riwayat10_{$user->id}_{$todayStr}",
            120,
            function () use ($user, $today) {
                $workdays = [];
                $cursor = $today->copy();
                while (count($workdays) < 10) {
                    if ($cursor->isWeekday()) {
                        $workdays[] = $cursor->copy();
                    }
                    $cursor->subDay();
                }

                $oldestWorkday = end($workdays);
                $absensi10Hari = AbsensiHarian::query()
                    ->where('user_id', $user->id)
                    ->whereBetween('tanggal', [$oldestWorkday->format('Y-m-d'), $today->format('Y-m-d')])
                    ->get()
                    ->keyBy(fn (AbsensiHarian $a) => \Illuminate\Support\Carbon::parse($a->tanggal)->format('Y-m-d'));

                $rows = [];
                foreach ($workdays as $date) {
                    $absen = $absensi10Hari->get($date->format('Y-m-d'));

                    $rows[] = [
                        'hari' => $date->translatedFormat('l'),
                        'tanggal' => $date->translatedFormat('d M Y'),
                        'status' => $absen?->status,
                        'jam_masuk' => $absen?->jam_masuk,
                        'jam_pulang' => $absen?->jam_pulang,
                    ];
                }

                return $rows;
            }
        );

        $unreadNotifCount = $user->unreadNotifications()->count();
        $recentNotifications = $user->notifications()->latest()->limit(15)->get();

        // Hitung Jam Kerja Efektif ASN (Standar 7j 30m/hari atau 37j 30m/minggu, non-istirahat)
        $menitHariIni = $absensiHariIni ? $absensiHariIni->hitungMenitKerjaEfektif() : 0;
        $bulanStats = \Illuminate\Support\Facades\Cache::remember(
            "dashboard_user_bulan_{$user->id}_{$today->year}_{$today->month}",
            120,
            function () use ($user, $today) {
                $allBulanIni = AbsensiHarian::where('user_id', $user->id)
                    ->whereBetween('tanggal', [
                        $today->copy()->startOfMonth()->toDateString(),
                        $today->copy()->endOfMonth()->toDateString(),
                    ])
                    ->get();
                $totalMenit = (int) $allBulanIni->sum(fn (AbsensiHarian $a) => $a->hitungMenitKerjaEfektif());
                $target = AbsensiHarian::hitungTargetBulananAsn($today->month, $today->year);
                $persen = $target['target_menit'] > 0
                    ? min(100, (int) round(($totalMenit / $target['target_menit']) * 100))
                    : 0;

                return [
                    'total_menit' => $totalMenit,
                    'target' => $target,
                    'persen' => $persen,
                ];
            }
        );
        $totalMenitBulanIni = $bulanStats['total_menit'];
        $targetBulananAsn = $bulanStats['target'];
        $persenBulanIni = $bulanStats['persen'];

        $tema = request()->query('tema', $pengaturan->portal_theme ?? 'default');

        $tanggalRiwayatSemua = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->riwayatSemuaTanggal)
            ? $this->riwayatSemuaTanggal
            : now()->toDateString();

        $todaySnap = \Illuminate\Support\Facades\Cache::remember(
            'dashboard_absensi_hari_ini_v3_' . today()->format('Y-m-d'),
            60,
            static function (): array {
                $pegawai = User::query()
                    ->bukanSuperAdmin()
                    ->where('aktif', true)
                    ->where('name', 'not like', '%Afrineldi%')
                    ->whereDoesntHave('jabatan', fn ($q) => $q->where('nama', 'like', '%Kepala Dinas%'))
                    ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'pa'))
                    ->orderBy('name')
                    ->get(['id', 'name', 'status_kerja']);
                $absen = AbsensiHarian::query()
                    ->whereDate('tanggal', today())
                    ->get(['user_id', 'status', 'jam_masuk', 'jam_pulang'])
                    ->keyBy('user_id');

                return ['pegawai' => $pegawai, 'absen' => $absen];
            },
        );

        $canCetakRekap = $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pimpinan', 'pa', 'pptk', 'ppk'])
            || $user->isKepalaBidang();

        $daftarBidangRekap = $canCetakRekap
            ? \Illuminate\Support\Facades\Cache::remember('rekap_absensi_bidang_list', 300, fn () => \App\Models\Bidang::orderBy('nama')->get(['id', 'nama']))
            : collect();

        $allPegawaiToday = \Illuminate\Support\Facades\Cache::remember(
            'dashboard_all_pegawai_aktif_v1',
            120,
            static fn () => User::query()
                ->bukanSuperAdmin()
                ->where('aktif', true)
                ->with(['jabatan:id,nama', 'roles:id,name'])
                ->orderBy('name')
                ->get(['id', 'name', 'jabatan_id', 'eselon'])
        );

        $kepalaBidangUserIds = \Illuminate\Support\Facades\Cache::remember(
            'dashboard_kepala_bidang_ids_v1',
            300,
            static fn () => \App\Models\Bidang::whereNotNull('kepala_id')->pluck('kepala_id')->flip()
        );

        $absenTodayMap = AbsensiHarian::query()
            ->whereDate('tanggal', $tanggalRiwayatSemua)
            ->get(['user_id', 'status', 'jam_masuk', 'jam_pulang'])
            ->keyBy('user_id');

        $kasusDisiplinAktif = \App\Models\PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin')
            ? \App\Models\KasusDisiplin::query()
                ->with(['pegawai:id,name', 'atasanLangsung:id,name'])
                ->whereHas('pegawai', fn ($p) => $p->where('aktif', true))
                ->whereNotIn('status_alur', ['pemulihan', 'selesai_pembinaan'])
                ->where(function ($q) use ($user): void {
                    $q->where('user_id', $user->id)
                        ->orWhere('atasan_langsung_id', $user->id)
                        ->orWhere('pejabat_pemeriksa_id', $user->id)
                        ->orWhere('pejabat_penghukum_id', $user->id);
                })
                ->latest('id')
                ->limit(3)
                ->get()
            : collect();

        return view('livewire.mobile.dashboard-rhoe', [
            'kasusDisiplinAktif' => $kasusDisiplinAktif,
            'riwayatSemuaTanggal' => $tanggalRiwayatSemua,
            'todaySnap' => $todaySnap,
            'canCetakRekap' => $canCetakRekap,
            'daftarBidangRekap' => $daftarBidangRekap,
            'allPegawaiToday' => $allPegawaiToday,
            'kepalaBidangUserIds' => $kepalaBidangUserIds,
            'absenTodayMap' => $absenTodayMap,
            'kadisAbsenInfo' => $kadisAbsenInfo,
            'user' => $user,
            'modeSimulasi' => $modeSimulasi,
            'hariLiburHariIni' => $hariLiburHariIni,
            'infoLiburHariIni' => $infoLiburHariIni,
            'unreadNotifCount' => $unreadNotifCount,
            'recentNotifications' => $recentNotifications,
            'jamKerjaAsn' => [
                'harian_menit' => $menitHariIni,
                'persen_harian' => min(100, (int) round(($menitHariIni / max(1, AbsensiHarian::TARGET_MENIT_HARIAN_ASN)) * 100)),
                'harian_format' => AbsensiHarian::formatDurasiJamMenit($menitHariIni),
                'target_harian_format' => AbsensiHarian::formatDurasiJamMenit(AbsensiHarian::TARGET_MENIT_HARIAN_ASN),
                'target_mingguan_format' => AbsensiHarian::formatDurasiJamMenit(AbsensiHarian::TARGET_MENIT_MINGGUAN_ASN),
                'bulanan_menit' => $totalMenitBulanIni,
                'bulanan_format' => AbsensiHarian::formatDurasiJamMenit($totalMenitBulanIni),
                'target_bulanan_format' => $targetBulananAsn['target_format'],
                'hari_kerja_bulan' => $targetBulananAsn['hari_kerja'],
                'persen_bulanan' => $persenBulanIni,
            ],
            'hariIni' => [
                'sudah_masuk' => $sudahMasuk,
                'sudah_pulang' => $sudahPulang,
                'jam_masuk' => $absensiHariIni->jam_masuk ?? null,
                'jam_pulang' => $absensiHariIni->jam_pulang ?? null,
                'status' => $absensiHariIni->status ?? null,
                'buka_masuk' => $bukaMasuk,
                'tutup_masuk' => $tutupMasuk,
                'jam_pulang_resmi' => $jamPulangResmi,
                'tutup_pulang' => $tutupPulang,
                'belum_buka_masuk' => $belumBukaMasuk,
                'lewat_batas_masuk' => $lewatBatasMasuk,
                'belum_jam_pulang' => $belumJamPulang,
                'lewat_batas_pulang' => $lewatBatasPulang,
                'is_admin' => $isAdmin,
            ],
            'riwayat7Hari' => $riwayat7Hari,
            'menuCounts' => [
                'izin' => \App\Models\PengajuanIzin::where('user_id', $user->id)->count(),
                'bank_aktivitas' => \App\Models\Aktivitas::query()
                    ->where(function ($q) use ($user): void {
                        $q->where('user_id', $user->id)
                            ->orWhereNull('user_id');
                        if ($user->bidang_id) {
                            $q->orWhere('bidang_id', $user->bidang_id);
                        }
                    })
                    ->count(),
                'agenda' => \App\Models\AgendaKegiatan::query()
                    ->when(! $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'pa', 'kadis']), fn ($q) => $q->where(fn ($sub) => $sub->whereHas('disposisis', fn ($d) => $d->where('user_id', $user->id))->orWhere('created_by', $user->id)))
                    ->where(function ($q): void {
                        $today = today()->toDateString();
                        $nowTime = now()->format('H:i:s');
                        $q->whereRaw('COALESCE(tanggal_selesai, tanggal) > ?', [$today])
                            ->orWhere(function ($sub) use ($today, $nowTime): void {
                                $sub->whereRaw('COALESCE(tanggal_selesai, tanggal) = ?', [$today])
                                    ->where(function ($t) use ($nowTime): void {
                                        $t->where('sampai_selesai', true)
                                            ->orWhereNull('jam_selesai')
                                            ->orWhere('jam_selesai', '>=', $nowTime);
                                    });
                            });
                    })
                    ->count(),
                'pegawai' => User::query()->bukanSuperAdmin()->where('aktif', true)->count(),
                'persetujuan' => $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'admin_keuangan', 'kabid', 'pptk', 'ppk', 'pa', 'kepala_dinas', 'kadis', 'sekretaris', 'kasi'])
                    ? Persetujuan::countPendingForUser($user)
                    : 0,
                'surat_tugas' => \App\Models\SuratTugas::query()
                    ->where(fn ($q) => $q->whereIn('status', ['draft', 'koreksi', 'diajukan', 'menunggu'])
                        ->orWhereDate('tanggal_selesai', '>=', today()))
                    ->when(! $user->canManageSuratTugas(), fn ($q) => $q->where(fn ($sub) => $sub->whereHas('pegawais', fn ($p) => $p->where('users.id', $user->id))->orWhereJsonContains('penanggung_jawab_ids', $user->id)->orWhereJsonContains('koordinator_acara_ids', $user->id)->orWhere('penanggung_jawab_id', $user->id)))
                    ->count(),
            ],
        ]);
    }
}
