<?php

namespace App\Livewire\Mobile;

use App\Enums\Eselon;
use App\Enums\GolonganRuang;
use App\Enums\JenjangPendidikan;
use App\Enums\StatusKepegawaian;
use App\Models\AbsensiHarian;
use App\Models\Bidang;
use App\Models\Jabatan;
use App\Models\Lhk;
use App\Models\PengaturanAplikasi;
use App\Models\RiwayatGolongan;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.mobile')]
#[Title('Profil Pegawai - Absensi LHK Mobile')]
class Profil extends Component
{
    public bool $isKepegawaianPage = false;
    use WithFileUploads;

    public $activeTab = 'menu'; // 'menu', 'utama', 'administrasi', 'golongan', 'jabatan', 'pendidikan', 'keluarga'
    public bool $fullEditMode = false;
    public string $impersonateSearch = '';
    public bool $showImpersonateModal = false;
    public $isEditing = false;

    // Filter Statistik Bulan & Tahun
    public int $bulan;
    public int $tahun;

    // Editable Fields
    public $name = '';
    public string $nip = '';
    public $email = '';
    public $no_hp = '';
    public $no_telp = '';
    public $alamat = '';
    public $agama = '';
    public string $jenis_kelamin = '';
    public $nik = '';
    public $no_kk = '';
    public string $nama_pasangan = '';
    public string $nama_anak = '';
    public $npwp = '';
    public string $tanggal_npwp = '';
    public $no_bpjs = '';
    public $no_taspen = '';
    public $tempat_lahir = '';
    public $tanggal_lahir = '';
    public $gelar_depan = '';
    public $gelar_belakang = '';
    public $pendidikan = '';
    public $jenjang_pendidikan = '';
    public $password = '';
    public $password_confirmation = '';
    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $new_avatar;

    public bool $showKelengkapanModal = false;
    public string $filterKelengkapan = 'all';

    // Tab Pangkat / Golongan
    public string $eselon = '';
    public ?int $editingGolonganId = null;
    public string $gol_golongan = '';
    public string $gol_nama_pangkat = '';
    public string $gol_nomor_sk = '';
    public string $gol_tanggal_sk = '';
    public string $gol_tmt_golongan = '';
    public bool $gol_is_terakhir = false;
    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $gol_file_sk = null;

    // Tab Peran & Hak Akses
    public ?int $editingRoleId = null;
    public string $editingRoleName = '';
    /** @var array<int, int|string> */
    public array $roleUserIds = [];

    // Tab Pengaturan Sistem
    public string $cfg_nama_aplikasi = '';
    public string $cfg_sub_nama = '';
    public string $cfg_nama_dinas = '';
    public int $cfg_radius_meter = 50;
    public bool $cfg_mode_simulasi = false;
    public string $cfg_tahun_anggaran = '';
    public string $cfg_kontak_bantuan = '';
    public string $cfg_alamat_kantor = '';

    // Tab Jabatan
    public string $status_kepegawaian = '';
    public ?int $jabatan_id = null;
    public ?int $bidang_id = null;

    // Ganti Password
    public bool $showPasswordModal = false;
    public string $password_lama = '';
    public string $password_baru = '';
    public string $password_baru_confirmation = '';
    public ?int $atasan_id = null;
    public ?int $editingJabatanId = null;
    public string $jab_nama_jabatan = '';
    public string $jab_jenis_jabatan = 'Struktural';
    public string $jab_unit_kerja = '';
    public string $jab_nomor_sk = '';
    public string $jab_tanggal_sk = '';
    public string $jab_tmt_jabatan = '';
    public bool $jab_is_sekarang = false;
    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $jab_file_sk = null;

    // Tab Pendidikan
    public ?int $editingPendidikanId = null;
    public string $pend_jenjang = '';
    public string $pend_nama_institusi = '';
    public string $pend_jurusan = '';
    public string $pend_tahun_lulus = '';
    public string $pend_nomor_ijazah = '';
    public bool $pend_is_terakhir = false;
    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $pend_file_ijazah = null;

    /** @var array<string, bool> */
    public array $modulAktif = [];

    public function mount()
    {
        $this->bulan = (int) date('m');
        $this->tahun = (int) date('Y');
        $this->loadUserData();

        /** @var User|null $user */
        $user = Auth::user();
        if ($user?->hasRole('super_admin')) {
            $this->modulAktif = PengaturanAplikasi::getModulAktifMap();
        }
        $impersonatorId = session('impersonate_original_id') ?: request()->cookie('sakti_impersonator_id');
        if ($impersonatorId && ! session()->has('impersonate_original_id')) {
            $orig = User::find((int) $impersonatorId);
            if ($orig && $orig->hasRole('super_admin')) {
                session(['impersonate_original_id' => $orig->id]);
            }
        }

        if (($user?->hasRole('super_admin') || session()->has('impersonate_original_id')) && request()->boolean('pindah_akun')) {
            $this->showImpersonateModal = true;
        }
    }

    public function toggleModul(string $key): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user?->hasRole('super_admin')) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Akses Ditolak',
                'message' => 'Hanya Super Admin yang dapat mengubah pengaturan modul.',
            ]);
            return;
        }

        if (! array_key_exists($key, PengaturanAplikasi::DEFAULT_MODULES)) {
            return;
        }

        $current = PengaturanAplikasi::getModulAktifMap();
        $current[$key] = ! ($current[$key] ?? false);

        $pengaturan = PengaturanAplikasi::getPengaturan();
        $pengaturan->update(['modul_aktif' => $current]);
        $this->modulAktif = PengaturanAplikasi::getModulAktifMap();

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Pengaturan Modul Diperbarui',
            'message' => 'Perubahan status modul langsung diterapkan di Web Admin & Mobile.',
        ]);
    }

    public function prevMonth()
    {
        $date = Carbon::createFromDate($this->tahun, $this->bulan, 1)->subMonth();
        $this->bulan = (int) $date->format('m');
        $this->tahun = (int) $date->format('Y');
    }

    public function nextMonth()
    {
        $date = Carbon::createFromDate($this->tahun, $this->bulan, 1)->addMonth();
        $this->bulan = (int) $date->format('m');
        $this->tahun = (int) $date->format('Y');
    }

    public function loadUserData()
    {
        /** @var User $user */
        $user = Auth::user()->load(['jabatan', 'bidang', 'atasan', 'jadwalKerja', 'riwayatGolongan', 'riwayatJabatan', 'riwayatPendidikan']);

        $this->name = $user->name ?? '';
        $this->nip = $user->nip ?? '';
        $this->email = $user->email ?? '';
        $this->no_hp = $user->no_hp ?? '';
        $this->no_telp = $user->no_telp ?? '';
        $this->alamat = $user->alamat ?? '';
        $this->agama = $user->agama ?? '';
        $this->jenis_kelamin = (string) ($user->jenis_kelamin?->value ?? ($user->jenis_kelamin ?? ''));
        $this->nik = ($user->nik && str_contains(strtoupper((string) $user->nik), 'E'))
            ? number_format((float) $user->nik, 0, '', '')
            : ($user->nik ?? '');
        $this->no_kk = ($user->no_kk && str_contains(strtoupper((string) $user->no_kk), 'E'))
            ? number_format((float) $user->no_kk, 0, '', '')
            : ($user->no_kk ?? '');
        $this->nama_pasangan = $user->nama_pasangan ?? '';
        $this->nama_anak = $user->nama_anak ?? '';
        $this->npwp = $user->npwp ?? '';
        $this->tanggal_npwp = $user->tanggal_npwp ? $user->tanggal_npwp->format('Y-m-d') : '';
        $this->no_bpjs = $user->no_bpjs ?? '';
        $this->no_taspen = $user->no_taspen ?? '';
        $this->tempat_lahir = $user->tempat_lahir ?? '';
        $this->tanggal_lahir = $user->tanggal_lahir ? $user->tanggal_lahir->format('Y-m-d') : '';
        $this->gelar_depan = $user->gelar_depan ?? '';
        $this->gelar_belakang = $user->gelar_belakang ?? '';
        $this->pendidikan = $user->pendidikan ?? '';
        $this->jenjang_pendidikan = $user->jenjang_pendidikan ?? '';
        $this->eselon = (string) ($user->eselon?->value ?? ($user->eselon ?? ''));
        $this->status_kepegawaian = (string) ($user->status_kepegawaian?->value ?? ($user->status_kepegawaian ?? ''));
        $this->jabatan_id = $user->jabatan_id;
        $this->bidang_id = $user->bidang_id;
        $this->atasan_id = $user->atasan_id;
        $this->password = '';
        $this->password_confirmation = '';

        $latestGol = $user->riwayatGolongan->firstWhere('is_golongan_terakhir', true) ?? $user->riwayatGolongan->first();
        $this->fillGolonganForm($latestGol);

        $latestJab = $user->riwayatJabatan->firstWhere('is_jabatan_sekarang', true) ?? $user->riwayatJabatan->first();
        $this->fillJabatanForm($latestJab);

        $latestPend = $user->riwayatPendidikan->firstWhere('is_pendidikan_terakhir', true) ?? $user->riwayatPendidikan->last();
        $this->fillPendidikanForm($latestPend);
    }

    private function fillGolonganForm(?RiwayatGolongan $item): void
    {
        $this->editingGolonganId = $item?->id;
        $this->gol_golongan = (string) ($item?->golongan?->value ?? ($item?->golongan ?? ''));
        $this->gol_nama_pangkat = $item?->nama_pangkat ?? '';
        $this->gol_nomor_sk = $item?->nomor_sk ?? '';
        $this->gol_tanggal_sk = $item?->tanggal_sk ? $item->tanggal_sk->format('Y-m-d') : '';
        $this->gol_tmt_golongan = $item?->tmt_golongan ? $item->tmt_golongan->format('Y-m-d') : '';
        $this->gol_is_terakhir = $item ? (bool) $item->is_golongan_terakhir : false;
    }

    private function fillJabatanForm(?RiwayatJabatan $item): void
    {
        $this->editingJabatanId = $item?->id;
        $this->jab_nama_jabatan = $item?->nama_jabatan ?? '';
        $this->jab_jenis_jabatan = $item?->jenis_jabatan ?? 'Struktural';
        $this->jab_unit_kerja = $item?->unit_kerja ?? '';
        $this->jab_nomor_sk = $item?->nomor_sk ?? '';
        $this->jab_tanggal_sk = $item?->tanggal_sk ? $item->tanggal_sk->format('Y-m-d') : '';
        $this->jab_tmt_jabatan = $item?->tmt_jabatan ? $item->tmt_jabatan->format('Y-m-d') : '';
        $this->jab_is_sekarang = $item ? (bool) $item->is_jabatan_sekarang : false;
    }

    private function fillPendidikanForm(?RiwayatPendidikan $item): void
    {
        $this->editingPendidikanId = $item?->id;
        $this->pend_jenjang = (string) ($item?->jenjang?->value ?? ($item?->jenjang ?? ''));
        $this->pend_nama_institusi = $item?->nama_institusi ?? '';
        $this->pend_jurusan = $item?->jurusan ?? '';
        $this->pend_tahun_lulus = $item?->tahun_lulus ? (string) $item->tahun_lulus : '';
        $this->pend_nomor_ijazah = $item?->nomor_ijazah ?? '';
        $this->pend_is_terakhir = $item ? (bool) $item->is_pendidikan_terakhir : false;
    }

    public function newGolongan(): void
    {
        $this->fillGolonganForm(null);
        $this->dispatch('open-gol-modal');
    }

    public function editGolongan(int $id): void
    {
        $item = RiwayatGolongan::where('user_id', Auth::id())->find($id);
        if ($item) {
            $this->fillGolonganForm($item);
            $this->dispatch('open-gol-modal');
        }
    }

    public function deleteGolongan(int $id, \App\Services\Mobile\ProfilService $service): void
    {
        $service->deleteRiwayat(RiwayatGolongan::class, (int) Auth::id(), $id);
        $this->dispatch('toast', message: 'Riwayat pangkat/golongan berhasil dihapus.');
    }

    public function newJabatan(): void
    {
        $this->fillJabatanForm(null);
        $this->dispatch('open-jabatan-modal');
    }

    public function editJabatan(int $id): void
    {
        $item = RiwayatJabatan::where('user_id', Auth::id())->find($id);
        if ($item) {
            $this->fillJabatanForm($item);
            $this->dispatch('open-jabatan-modal');
        }
    }

    public function deleteJabatan(int $id, \App\Services\Mobile\ProfilService $service): void
    {
        $service->deleteRiwayat(RiwayatJabatan::class, (int) Auth::id(), $id);
        $this->dispatch('toast', message: 'Riwayat jabatan berhasil dihapus.');
    }

    public function newPendidikan(): void
    {
        $this->fillPendidikanForm(null);
        $this->dispatch('open-pendidikan-modal');
    }

    public function editPendidikan(int $id): void
    {
        $item = RiwayatPendidikan::where('user_id', Auth::id())->find($id);
        if ($item) {
            $this->fillPendidikanForm($item);
            $this->dispatch('open-pendidikan-modal');
        }
    }

    public function deletePendidikan(int $id, \App\Services\Mobile\ProfilService $service): void
    {
        $service->deleteRiwayat(RiwayatPendidikan::class, (int) Auth::id(), $id);
        $this->dispatch('toast', message: 'Riwayat pendidikan berhasil dihapus.');
    }

    public function setTab(string $tab, bool $openMenu = false): void
    {
        $this->activeTab = $tab;

        if ($openMenu) {
            $this->dispatch('open-pengaturan-menu');
        }
    }

    public function editRoleUsers(int $roleId): void
    {
        /** @var User|null $auth */
        $auth = Auth::user();
        abort_unless($auth && ($auth->hasRole('super_admin') || $auth->can('ViewAny:Role')), 403);

        $role = \Spatie\Permission\Models\Role::with('users:id')->find($roleId);
        if ($role) {
            $this->editingRoleId = $role->id;
            $this->editingRoleName = $role->name;
            $this->roleUserIds = $role->users->pluck('id')->all();
            $this->dispatch('open-role-modal');
        }
    }

    public function saveRoleUsers(): void
    {
        /** @var User|null $auth */
        $auth = Auth::user();
        abort_unless($auth && ($auth->hasRole('super_admin') || $auth->can('ViewAny:Role')), 403);

        if (! $this->editingRoleId) {
            return;
        }

        $role = \Spatie\Permission\Models\Role::find($this->editingRoleId);
        if ($role) {
            $role->users()->sync(array_map('intval', $this->roleUserIds));
            $this->dispatch('toast', message: "Daftar user peran {$role->name} berhasil diperbarui.");
        }
    }

    public function openAppConfigModal(): void
    {
        /** @var User|null $auth */
        $auth = Auth::user();
        abort_unless($auth && $auth->hasAnyRole(['super_admin', 'admin']), 403);

        $cfg = \App\Models\PengaturanAplikasi::first();
        if ($cfg) {
            $this->cfg_nama_aplikasi = (string) ($cfg->nama_aplikasi ?? '');
            $this->cfg_sub_nama = (string) ($cfg->sub_nama ?? '');
            $this->cfg_nama_dinas = (string) ($cfg->nama_dinas ?? '');
            $this->cfg_radius_meter = (int) ($cfg->radius_meter ?? 50);
            $this->cfg_mode_simulasi = (bool) ($cfg->mode_simulasi ?? false);
            $this->cfg_tahun_anggaran = (string) ($cfg->tahun_anggaran_aktif ?? '');
            $this->cfg_kontak_bantuan = (string) ($cfg->kontak_bantuan ?? '');
            $this->cfg_alamat_kantor = (string) ($cfg->alamat_kantor ?? '');
            $this->dispatch('open-app-config-modal');
        }
    }

    public function saveAppConfig(): void
    {
        /** @var User|null $auth */
        $auth = Auth::user();
        abort_unless($auth && $auth->hasAnyRole(['super_admin', 'admin']), 403);

        $cfg = \App\Models\PengaturanAplikasi::first();
        if ($cfg) {
            $cfg->update([
                'nama_aplikasi' => $this->cfg_nama_aplikasi,
                'sub_nama' => $this->cfg_sub_nama,
                'nama_dinas' => $this->cfg_nama_dinas,
                'radius_meter' => max(10, $this->cfg_radius_meter),
                'mode_simulasi' => $this->cfg_mode_simulasi,
                'tahun_anggaran_aktif' => $this->cfg_tahun_anggaran,
                'kontak_bantuan' => $this->cfg_kontak_bantuan,
                'alamat_kantor' => $this->cfg_alamat_kantor,
            ]);
            $this->dispatch('toast', message: 'Konfigurasi sistem berhasil disimpan.');
        }
    }

    public function syncAppInfo(): void
    {
        /** @var User|null $auth */
        $auth = Auth::user();
        abort_unless($auth && $auth->hasAnyRole(['super_admin', 'admin']), 403);

        $result = \App\Models\PengaturanAplikasi::syncAppInfo();
        $this->dispatch('toast', message: "Info aplikasi disinkronkan ({$result['versi']}).");
    }

    public function updatedGolGolongan(?string $value): void
    {
        if (blank($value)) {
            $this->gol_nama_pangkat = '';

            return;
        }

        $label = GolonganRuang::tryFrom($value)?->getLabel();
        if ($label && str_contains($label, ' - ')) {
            $this->gol_nama_pangkat = trim((string) str($label)->after(' - '));
        }
    }

    public function ubahPassword(): void
    {
        $this->validate([
            'password_baru' => 'required|string|min:6|confirmed',
        ], [
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($this->password_baru),
        ]);

        $this->reset(['password_lama', 'password_baru', 'password_baru_confirmation', 'showPasswordModal']);
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Password Diperbarui',
            'message' => 'Password Anda berhasil diubah.',
        ]);
    }

    public function updatedNewAvatar()
    {
        $this->validate([
            'new_avatar' => 'required|image|max:2048',
        ], [
            'new_avatar.required' => 'Pilih file foto terlebih dahulu.',
            'new_avatar.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
            'new_avatar.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        /** @var User $freshUser */
        $freshUser = User::findOrFail(Auth::id());

        // Hapus avatar lama dari storage jika ada
        $oldAvatar = $freshUser->avatar_url;
        if (!empty($oldAvatar) && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldAvatar)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldAvatar);
        }

        $raw = @file_get_contents($this->new_avatar->getRealPath());
        $img = $raw !== false ? @imagecreatefromstring($raw) : false;

        if ($img !== false) {
            $w = imagesx($img);
            $h = imagesy($img);
            $maxDim = 512;
            if ($w > $maxDim || $h > $maxDim) {
                $ratio = min($maxDim / $w, $maxDim / $h);
                $nw = max(1, (int) round($w * $ratio));
                $nh = max(1, (int) round($h * $ratio));
                $resized = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);
                $img = $resized;
            }
            ob_start();
            imagejpeg($img, null, 80);
            $compressed = ob_get_clean();
            imagedestroy($img);

            $path = 'avatars/' . \Illuminate\Support\Str::random(40) . '.jpg';
            \Illuminate\Support\Facades\Storage::disk('public')->put($path, (string) $compressed);
        } else {
            $path = $this->new_avatar->store('avatars', 'public');
        }
        $freshUser->update(['avatar_url' => $path]);

        $this->new_avatar = null;

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Foto Profil Berhasil Diganti!',
            'message' => 'Foto profil terbaru Anda telah tersimpan.',
        ]);
    }

    public function saveCroppedAvatar(string $dataUrl): void
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUrl, $matches)) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Format Tidak Valid',
                'message' => 'Pilih file gambar JPG, PNG, atau WEBP.',
            ]);
            return;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Ukuran Terlalu Besar',
                'message' => 'Ukuran foto hasil crop maksimal 2MB.',
            ]);
            return;
        }

        /** @var User $freshUser */
        $freshUser = User::findOrFail(Auth::id());

        $oldAvatar = $freshUser->avatar_url;
        if (! empty($oldAvatar) && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldAvatar)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldAvatar);
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $path = 'avatars/' . $freshUser->id . '_' . time() . '.' . $ext;
        \Illuminate\Support\Facades\Storage::disk('public')->put($path, $binary);
        $freshUser->update(['avatar_url' => $path]);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Foto Profil Diperbarui!',
            'message' => 'Foto profil hasil crop berhasil disimpan.',
        ]);
    }

    public function toggleEdit(bool $full = false): void
    {
        $this->fullEditMode = $full;
        $this->isEditing = !$this->isEditing;
        if ($this->isEditing) {
            $this->loadUserData();
            $this->password = '';
            $this->password_confirmation = '';
        } else {
            $this->new_avatar = null;
            $this->loadUserData(); // Cancel & reset
        }
    }

    public function updatedGolFileSk(): void
    {
        $this->validatePdfUpload('gol_file_sk');
    }

    public function updatedJabFileSk(): void
    {
        $this->validatePdfUpload('jab_file_sk');
    }

    public function updatedPendFileIjazah(): void
    {
        $this->validatePdfUpload('pend_file_ijazah');
    }

    private function validatePdfUpload(string $field): void
    {
        try {
            $this->validateOnly($field, [
                $field => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
            ], [
                "{$field}.max" => 'Ukuran file melebihi batas maksimal 2 MB. Silakan kompres file PDF terlebih dahulu sebelum mengunggah.',
                "{$field}.mimes" => 'Format file harus berupa PDF.',
                "{$field}.uploaded" => 'File gagal diunggah. Pastikan ukuran file maksimal 2 MB (kompres terlebih dahulu jika lebih besar).',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->{$field} = null;
            throw $e;
        }
    }

    public function save()
    {
        /** @var User $freshUser */
        $freshUser = User::findOrFail(Auth::id());

        if ($this->activeTab === 'golongan') {
            $this->saveGolongan($freshUser);
        } elseif ($this->activeTab === 'jabatan') {
            $this->saveJabatan($freshUser);
        } elseif ($this->activeTab === 'pendidikan') {
            $this->savePendidikan($freshUser);
        } elseif ($this->activeTab === 'keluarga') {
            $freshUser->update([
                'nik' => $this->nik ?: null,
                'no_kk' => $this->no_kk ?: null,
                'nama_pasangan' => $this->nama_pasangan ?: null,
                'nama_anak' => $this->nama_anak ?: null,
                'alamat' => $this->alamat ?: null,
            ]);
        } else {
            $this->saveUtama($freshUser);
        }

        $this->password = '';
        $this->password_confirmation = '';
        $this->isEditing = false;
        $this->fullEditMode = false;
        $this->loadUserData();

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Tersimpan!',
            'message' => 'Data profil Anda berhasil diperbarui.',
        ]);
    }

    private function saveGolongan(User $freshUser): void
    {
        if ($this->gol_golongan === '') {
            return;
        }

        if ($this->gol_is_terakhir) {
            RiwayatGolongan::where('user_id', $freshUser->id)
                ->when($this->editingGolonganId, fn($q) => $q->where('id', '!=', $this->editingGolonganId))
                ->update(['is_golongan_terakhir' => false]);
        }

        $payload = [
            'golongan' => $this->gol_golongan,
            'nama_pangkat' => $this->gol_nama_pangkat,
            'nomor_sk' => $this->gol_nomor_sk ?: null,
            'tanggal_sk' => $this->gol_tanggal_sk ?: null,
            'tmt_golongan' => $this->gol_tmt_golongan ?: null,
            'is_golongan_terakhir' => $this->gol_is_terakhir,
        ];

        if ($this->gol_file_sk) {
            $this->validatePdfUpload('gol_file_sk');
            $path = $this->gol_file_sk->store('riwayat-golongan/sk', 'public');
            $payload['file_sk_golongan'] = $path;

            try {
                $fullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
                $text = (new \Smalot\PdfParser\Parser())->parseFile($fullPath)->getText();
                if (preg_match('/Masa\s+Kerja\s+Golongan\s*:?\s*(\d+)\s*Tahun\s*(\d+)\s*Bulan/i', $text, $m)) {
                    $payload['masa_kerja_tahun'] = (int) $m[1];
                    $payload['masa_kerja_bulan'] = (int) $m[2];
                }
            } catch (\Throwable) {
                // Abaikan jika PDF hasil scan (tidak memiliki layer teks)
            }

            $this->gol_file_sk = null;
        }

        $existing = $this->editingGolonganId
            ? RiwayatGolongan::where('user_id', $freshUser->id)->find($this->editingGolonganId)
            : RiwayatGolongan::where('user_id', $freshUser->id)
                ->where('pangkat_golongan', $payload['pangkat_golongan'])
                ->where('nomor_sk', $payload['nomor_sk'])
                ->where('tmt_golongan', $payload['tmt_golongan'])
                ->first();

        if ($existing) {
            $existing->update($payload);
        } else {
            RiwayatGolongan::create($payload + ['user_id' => $freshUser->id]);
        }

        $this->editingGolonganId = null;
        $this->gol_golongan = '';
        $this->gol_nama_pangkat = '';
        $this->gol_nomor_sk = '';
        $this->gol_tanggal_sk = '';
        $this->gol_tmt_golongan = '';
        $this->gol_is_terakhir = false;
    }

    private function saveJabatan(User $freshUser): void
    {
        $freshUser->update([
            'status_kepegawaian' => $this->status_kepegawaian ?: null,
            'jabatan_id' => $this->jabatan_id ?: null,
            'eselon' => $this->eselon ?: null,
            'bidang_id' => $this->bidang_id ?: null,
            'atasan_id' => $this->atasan_id ?: null,
        ]);

        if (trim($this->jab_nama_jabatan) === '') {
            return;
        }

        if ($this->jab_is_sekarang) {
            RiwayatJabatan::where('user_id', $freshUser->id)
                ->when($this->editingJabatanId, fn($q) => $q->where('id', '!=', $this->editingJabatanId))
                ->update(['is_jabatan_sekarang' => false]);
        }

        $payload = [
            'nama_jabatan' => trim($this->jab_nama_jabatan),
            'jenis_jabatan' => $this->jab_jenis_jabatan ?: 'Struktural',
            'unit_kerja' => $this->jab_unit_kerja ?: null,
            'nomor_sk' => $this->jab_nomor_sk ?: null,
            'tanggal_sk' => $this->jab_tanggal_sk ?: null,
            'tmt_jabatan' => $this->jab_tmt_jabatan ?: null,
            'is_jabatan_sekarang' => $this->jab_is_sekarang,
        ];

        if ($this->jab_file_sk) {
            $this->validatePdfUpload('jab_file_sk');
            $payload['file_sk_jabatan'] = $this->jab_file_sk->store('riwayat-jabatan/sk', 'public');
            $this->jab_file_sk = null;
        }

        $existing = $this->editingJabatanId
            ? RiwayatJabatan::where('user_id', $freshUser->id)->find($this->editingJabatanId)
            : RiwayatJabatan::where('user_id', $freshUser->id)
                ->where('nama_jabatan', $payload['nama_jabatan'])
                ->where('nomor_sk', $payload['nomor_sk'])
                ->where('tmt_jabatan', $payload['tmt_jabatan'])
                ->first();

        if ($existing) {
            $existing->update($payload);
        } else {
            RiwayatJabatan::create($payload + ['user_id' => $freshUser->id]);
        }

        $this->editingJabatanId = null;
        $this->jab_nama_jabatan = '';
        $this->jab_jenis_jabatan = 'Struktural';
        $this->jab_unit_kerja = '';
        $this->jab_nomor_sk = '';
        $this->jab_tanggal_sk = '';
        $this->jab_tmt_jabatan = '';
        $this->jab_is_sekarang = false;
    }

    private function savePendidikan(User $freshUser): void
    {
        if ($this->pend_jenjang !== '' && trim($this->pend_nama_institusi) !== '') {
            if ($this->pend_is_terakhir) {
                RiwayatPendidikan::where('user_id', $freshUser->id)
                    ->when($this->editingPendidikanId, fn($q) => $q->where('id', '!=', $this->editingPendidikanId))
                    ->update(['is_pendidikan_terakhir' => false]);
            }

            $payload = [
                'jenjang' => $this->pend_jenjang,
                'nama_institusi' => trim($this->pend_nama_institusi),
                'jurusan' => $this->pend_jurusan ?: null,
                'tahun_lulus' => $this->pend_tahun_lulus !== '' ? (int) $this->pend_tahun_lulus : null,
                'nomor_ijazah' => $this->pend_nomor_ijazah ?: null,
                'is_pendidikan_terakhir' => $this->pend_is_terakhir,
            ];

            $existing = $this->editingPendidikanId
                ? RiwayatPendidikan::where('user_id', $freshUser->id)->find($this->editingPendidikanId)
                : null;

            if ($existing) {
                $existing->update($payload);
            } else {
                RiwayatPendidikan::create($payload + ['user_id' => $freshUser->id]);
            }

            return;
        }

        $freshUser->update([
            'jenjang_pendidikan' => $this->jenjang_pendidikan ?: null,
            'pendidikan' => $this->pendidikan ?: null,
        ]);
    }

    private function saveUtama(User $freshUser): void
    {
        // Sanitize nomor WhatsApp jika diisi (bersihkan non-angka dan standardisasi awal ke 08)
        if (!empty(trim((string) $this->no_hp))) {
            $cleanNoHp = preg_replace('/[^0-9]/', '', (string) $this->no_hp);
            if (str_starts_with($cleanNoHp, '62')) {
                $cleanNoHp = '0' . substr($cleanNoHp, 2);
            }
            $this->no_hp = $cleanNoHp;
        } else {
            $this->no_hp = null;
        }

        $this->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($freshUser->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email user wajib diisi.',
            'email.email' => 'Format email user tidak valid.',
            'email.unique' => 'Email user ini sudah digunakan akun lain.',
        ]);

        $data = [
            'name' => $this->name,
            'nip' => $this->nip ?: null,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'no_telp' => $this->no_telp,
            'alamat' => $this->alamat,
            'agama' => $this->agama,
            'jenis_kelamin' => $this->jenis_kelamin ?: null,
            'nik' => $this->nik,
            'no_kk' => $this->no_kk,
            'nama_pasangan' => $this->nama_pasangan ?: null,
            'nama_anak' => $this->nama_anak ?: null,
            'npwp' => $this->npwp,
            'tanggal_npwp' => $this->tanggal_npwp ?: null,
            'no_bpjs' => $this->no_bpjs,
            'no_taspen' => $this->no_taspen,
            'tempat_lahir' => $this->tempat_lahir,
            'tanggal_lahir' => $this->tanggal_lahir ?: null,
            'gelar_depan' => $this->gelar_depan,
            'gelar_belakang' => $this->gelar_belakang,
            'pendidikan' => $this->pendidikan,
            'jenjang_pendidikan' => $this->jenjang_pendidikan,
        ];

        // Hanya validasi dan ubah password jika user sengaja mengisinya
        if (!empty($this->password)) {
            $this->validate([
                'password' => 'min:6|same:password_confirmation',
                'password_confirmation' => 'required',
            ], [
                'password.min' => 'Password minimal 6 karakter.',
                'password.same' => 'Konfirmasi password baru tidak cocok.',
                'password_confirmation.required' => 'Ketik ulang password baru pada konfirmasi password.',
            ]);

            $data['password'] = Hash::make($this->password);
        }

        $freshUser->update($data);
    }

    public function impersonateUser(int $targetUserId): void
    {
        /** @var User|null $current */
        $current = Auth::user();
        if (!$current || (!$current->hasRole('super_admin') && !session()->has('impersonate_original_id'))) {
            return;
        }

        if (!session()->has('impersonate_original_id')) {
            session(['impersonate_original_id' => $current->id]);
        }

        $origId = (int) session('impersonate_original_id');
        cookie()->queue('sakti_impersonator_id', (string) $origId, 60 * 24 * 7);

        $target = User::find($targetUserId);
        if (! $target) {
            return;
        }

        $this->showImpersonateModal = false;
        Auth::guard('web')->login($target, true);
        session()->put('password_hash_web', $target->getAuthPassword());
        session()->save();
        $this->redirect(route('mobile.dashboard'), navigate: false);
    }

    public function stopImpersonating(): void
    {
        $originalId = session()->pull('impersonate_original_id') ?: request()->cookie('sakti_impersonator_id');
        cookie()->queue(cookie()->forget('sakti_impersonator_id'));

        if ($originalId && ($original = User::find((int) $originalId))) {
            Auth::guard('web')->login($original, true);
            session()->put('password_hash_web', $original->getAuthPassword());
            session()->save();
        }

        $this->redirect(route('mobile.profil'), navigate: false);
    }

    /**
     * Logout Akun dari Mobile
     */
    public function toggleDeviceBinding(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
            return;
        }

        $pengaturan = \App\Models\PengaturanAplikasi::getPengaturan();
        $pengaturan->update([
            'device_binding_enabled' => ! (bool) $pengaturan->device_binding_enabled,
        ]);

        $this->dispatch('notify', type: 'success', title: 'Pengaturan Disimpan', message: 'Pembatasan device ' . ($pengaturan->device_binding_enabled ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    public function tesKirimNotif(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'superadmin'])) {
            return;
        }

        $subscribersQuery = User::where('id', $user->id)->whereHas('pushSubscriptions');
        $fcmUsersQuery = User::where('id', $user->id)->whereNotNull('fcm_token')->where('fcm_token', '!=', '');

        $subscribers = $subscribersQuery->get();
        $fcmUsers = $fcmUsersQuery->get();
        $totalDevices = 0;

        foreach ($subscribers as $subscriber) {
            $totalDevices += $subscriber->pushSubscriptions()->count();
            $subscriber->sendWebPush(
                'Tes Notifikasi SAKTI',
                'Notifikasi Web Push berhasil dikirim pada ' . now()->format('H:i:s') . ' WIB.',
                route('mobile.dashboard')
            );
        }

        $fcmOnlyUsers = $fcmUsers;
        if ($fcmOnlyUsers->isNotEmpty()) {
            \App\Services\PushNotificationService::sendFcmToUsers(
                $fcmOnlyUsers,
                'Tes Notifikasi SAKTI',
                'Notifikasi Push Android berhasil dikirim pada ' . now()->format('H:i:s') . ' WIB.',
                ['url' => route('mobile.dashboard')]
            );
        }

        $totalFcm = $fcmUsers->count();
        $statusPush = ($subscribers->isNotEmpty() || $totalFcm > 0)
            ? "Terkirim ke {$totalDevices} perangkat Web Push & {$totalFcm} perangkat Android FCM."
            : 'Belum ada perangkat terdaftar Web Push / FCM (0 perangkat).';

        $this->dispatch(
            'notify',
            type: 'info',
            title: 'Tes Notifikasi SAKTI',
            message: 'Notifikasi berhasil dikirim pada ' . now()->format('H:i:s') . ' WIB. ' . $statusPush
        );
    }

    public function logout()
    {
        cookie()->queue(cookie()->forget('sakti_impersonator_id'));
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('mobile.login');
    }

    public string $buka_absen_masuk = '06:00';
    public string $jam_masuk = '07:30';
    public string $jam_masuk_jumat = '07:30';
    public string $tutup_absen_masuk = '10:30';
    public int $toleransi_terlambat = 0;
    public string $jam_pulang = '16:00';
    public string $jam_pulang_jumat = '16:30';
    public string $tutup_absen_pulang = '23:59';

    public function loadJamAbsensi(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']), 403);

        $jadwal = \App\Models\JadwalKerja::getDefault();
        if ($jadwal) {
            $this->buka_absen_masuk = substr((string) ($jadwal->buka_absen_masuk ?? '06:00'), 0, 5);
            $this->jam_masuk = substr((string) ($jadwal->jam_masuk_senin_kamis ?? '07:30'), 0, 5);
            $this->jam_masuk_jumat = substr((string) ($jadwal->jam_masuk_jumat ?? '07:30'), 0, 5);
            $this->tutup_absen_masuk = substr((string) ($jadwal->tutup_absen_masuk ?? '10:30'), 0, 5);
            $this->toleransi_terlambat = (int) ($jadwal->toleransi_terlambat_menit ?? 0);
            $this->jam_pulang = substr((string) ($jadwal->jam_pulang_senin_kamis ?? '16:00'), 0, 5);
            $this->jam_pulang_jumat = substr((string) ($jadwal->jam_pulang_jumat ?? '16:30'), 0, 5);
            $this->tutup_absen_pulang = substr((string) ($jadwal->tutup_absen_pulang ?? '23:59'), 0, 5);
        }
    }

    public function saveJamAbsensi(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian']), 403);

        $validated = $this->validate([
            'buka_absen_masuk' => 'required|date_format:H:i',
            'jam_masuk' => 'required|date_format:H:i',
            'jam_masuk_jumat' => 'required|date_format:H:i',
            'tutup_absen_masuk' => 'required|date_format:H:i',
            'toleransi_terlambat' => 'required|integer|min:0|max:180',
            'jam_pulang' => 'required|date_format:H:i',
            'jam_pulang_jumat' => 'required|date_format:H:i',
            'tutup_absen_pulang' => 'required|date_format:H:i',
        ]);

        \App\Models\JadwalKerja::getDefault()?->update([
            'buka_absen_masuk' => $validated['buka_absen_masuk'] . ':00',
            'jam_masuk_senin_kamis' => $validated['jam_masuk'] . ':00',
            'jam_masuk_jumat' => $validated['jam_masuk_jumat'] . ':00',
            'tutup_absen_masuk' => $validated['tutup_absen_masuk'] . ':00',
            'toleransi_terlambat_menit' => (int) $validated['toleransi_terlambat'],
            'jam_pulang_senin_kamis' => $validated['jam_pulang'] . ':00',
            'jam_pulang_jumat' => $validated['jam_pulang_jumat'] . ':00',
            'tutup_absen_pulang' => $validated['tutup_absen_pulang'] . ':00',
        ]);

        $this->dispatch('close-jam-absensi-modal');
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Jam Absensi Disimpan',
            'message' => 'Pengaturan jam masuk, pulang, dan tutup absen berhasil diperbarui.',
        ]);
    }

    public function render()
    {
        /** @var User $user */
        $user = User::with(['jabatan', 'bidang', 'atasan', 'jadwalKerja', 'riwayatGolongan', 'riwayatJabatan', 'riwayatPendidikan'])->find(Auth::id()) ?? Auth::user();

        // Statistik Bulan dan Tahun Terpilih (hanya query saat tab statistik aktif)
        $selectedDate = Carbon::createFromDate($this->tahun, $this->bulan, 1);
        $statistik = [
            'hadir' => 0,
            'terlambat' => 0,
            'dinas_luar' => 0,
            'pulang_cepat' => 0,
            'tanpa_keterangan' => 0,
            'izin' => 0,
            'sakit' => 0,
            'lhk_dibuat' => 0,
        ];

        if ($this->activeTab === 'statistik') {
            $startOfMonth = $selectedDate->copy()->startOfMonth();
            $endOfMonth = $selectedDate->copy()->endOfMonth();

            $absensiBulanIni = AbsensiHarian::where('user_id', $user->id)
                ->whereBetween('tanggal', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get();

            $jadwalDefault = $user->getJadwalKerja();

            $statistik = [
                'hadir' => $absensiBulanIni->filter(fn($a) => in_array($a->status?->value ?? $a->status, ['hadir', 'terlambat']))->count(),
                'terlambat' => $absensiBulanIni->filter(fn($a) => ($a->status?->value ?? $a->status) === 'terlambat')->count(),
                'dinas_luar' => $absensiBulanIni->filter(fn($a) => ($a->status?->value ?? $a->status) === 'dinas_luar' || ($a->jenis_kehadiran?->value ?? $a->jenis_kehadiran) === 'dinas_luar')->count(),
                'pulang_cepat' => $absensiBulanIni->filter(function ($a) use ($jadwalDefault) {
                    if (empty($a->jam_pulang)) return false;
                    $jamPulangResmi = $jadwalDefault ? $jadwalDefault->getJamPulangHari($a->tanggal) : '16:00';
                    return $a->jam_pulang < $jamPulangResmi;
                })->count(),
                'tanpa_keterangan' => $absensiBulanIni->filter(fn($a) => in_array($a->status?->value ?? $a->status, ['tidak_hadir', 'alpa']) || (empty($a->jam_masuk) && empty($a->jam_pulang) && !in_array($a->status?->value ?? $a->status, ['izin', 'sakit', 'cuti', 'libur', 'dinas_luar'])))->count(),
                'izin' => $absensiBulanIni->filter(fn($a) => ($a->status?->value ?? $a->status) === 'izin')->count(),
                'sakit' => $absensiBulanIni->filter(fn($a) => ($a->status?->value ?? $a->status) === 'sakit')->count(),
                'lhk_dibuat' => Lhk::where('user_id', $user->id)
                    ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
                    ->count(),
            ];
        }

        $impersonateCandidates = ($this->showImpersonateModal && ($user->hasRole('super_admin') || session()->has('impersonate_original_id')))
            ? User::query()
            ->when($this->impersonateSearch, fn($q) => $q->where(fn($sub) => $sub
                ->where('name', 'like', '%' . $this->impersonateSearch . '%')
                ->orWhere('nip', 'like', '%' . $this->impersonateSearch . '%')))
            ->orderByRaw("CASE WHEN LOWER(name) LIKE '%super%' THEN 0 ELSE 1 END, id ASC")
            ->get(['id', 'name', 'nip'])
            : collect();

        $rekapKelengkapan = collect();
        $kelengkapanCounts = ['all' => 0, 'belum' => 0, 'lengkap' => 0];
        if ($this->showKelengkapanModal && $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
            $allRekap = User::query()
                ->with(['riwayatPendidikan:id,user_id,jenjang'])
                ->withCount(['riwayatGolongan', 'riwayatJabatan', 'riwayatPendidikan'])
                ->where('aktif', true)
                ->orderBy('name')
                ->get()
                ->map(function (User $pegawai) {
                    $jenjangs = $pegawai->riwayatPendidikan
                        ->pluck('jenjang')
                        ->map(fn($j) => strtoupper((string) ($j instanceof \BackedEnum ? $j->value : $j)))
                        ->all();

                    $hasSd = collect($jenjangs)->contains(fn($j) => str_contains($j, 'SD'));
                    $hasSltp = collect($jenjangs)->contains(fn($j) => str_contains($j, 'SLTP') || str_contains($j, 'SMP'));
                    $hasSlta = collect($jenjangs)->contains(fn($j) => str_contains($j, 'SLTA') || str_contains($j, 'SMA') || str_contains($j, 'SMK'));
                    $hasPt = collect($jenjangs)->contains(fn($j) => preg_match('/^(D1|D2|D3|D4|S1|S2|S3)/', $j) === 1);

                    $checks = [
                        'Data Utama' => ! empty($pegawai->name) && ! empty($pegawai->nip) && ! empty($pegawai->email) && ! empty($pegawai->no_hp),
                        'Administrasi' => ! empty($pegawai->nik) && ! empty($pegawai->npwp),
                        'Golongan' => (int) ($pegawai->riwayat_golongan_count ?? 0) > 0,
                        'Jabatan' => (int) ($pegawai->riwayat_jabatan_count ?? 0) > 0,
                        'Pendidikan' => (int) ($pegawai->riwayat_pendidikan_count ?? 0) > 0,
                        'Keluarga' => ! empty($pegawai->no_kk),
                    ];

                    $done = collect($checks)->filter()->count();
                    $pct = (int) round(($done / count($checks)) * 100);
                    $missing = collect($checks)->reject()->keys()->values()->all();

                    return [
                        'id' => $pegawai->id,
                        'name' => $pegawai->name,
                        'nip' => $pegawai->nip ?: '-',
                        'pct' => $pct,
                        'missing' => $missing,
                        'sd' => $hasSd,
                        'sltp' => $hasSltp,
                        'slta' => $hasSlta,
                        'pt' => $hasPt,
                    ];
                });

            $kelengkapanCounts = [
                'all' => $allRekap->count(),
                'belum' => $allRekap->where('pct', '<', 100)->count(),
                'lengkap' => $allRekap->where('pct', 100)->count(),
            ];

            $rekapKelengkapan = $allRekap
                ->when($this->filterKelengkapan === 'lengkap', fn($c) => $c->where('pct', 100))
                ->when($this->filterKelengkapan === 'belum', fn($c) => $c->where('pct', '<', 100))
                ->values();
        }

        return view('livewire.mobile.profil', [
            'user' => $user,
            'statistik' => $statistik,
            'bulanNama' => $selectedDate->translatedFormat('F Y'),
            'bulan' => $this->bulan,
            'tahun' => $this->tahun,
            'impersonateCandidates' => $impersonateCandidates,
            'rekapKelengkapan' => $rekapKelengkapan,
            'kelengkapanCounts' => $kelengkapanCounts,
            'eselonOptions' => Eselon::cases(),
            'golonganOptions' => GolonganRuang::cases(),
            'jenjangOptions' => JenjangPendidikan::cases(),
            'statusKepegawaianOptions' => StatusKepegawaian::cases(),
            'jabatanOptions' => $this->isEditing ? Jabatan::orderBy('nama')->get(['id', 'nama']) : collect(),
            'bidangOptions' => $this->isEditing ? Bidang::orderBy('nama')->get(['id', 'nama']) : collect(),
            'atasanOptions' => $this->isEditing ? User::query()->bukanSuperAdmin()->where('aktif', true)->where('id', '!=', $user->id)->orderBy('id')->get(['id', 'name']) : collect(),
        ]);
    }
}
