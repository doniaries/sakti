<?php

namespace App\Livewire\Mobile;

use App\Models\Instansi;
use App\Models\LokasiAbsen;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.mobile')]
#[Title('Pengaturan Lokasi & Peta Geofence - SAKTI')]
class PengaturanLokasi extends Component
{
    public float $latitude_kantor = -0.669694;
    public float $longitude_kantor = 100.927419;
    public int $radius_meter = 50;
    public string $alamat_kantor = '';
    public string $nama_dinas = '';
    public bool $mode_simulasi = false;
    public ?string $simulasi_jam_aktif = null;

    public ?int $editingLokasiId = null;
    /** @var array<int, int|string> */
    public array $editingUserIds = [];

    public ?int $editingTanggalLokasiId = null;
    public ?string $editTanggalMulai = null;
    public ?string $editTanggalSelesai = null;

    public string $newLokasiNama = '';
    public ?float $newLokasiLat = null;
    public ?float $newLokasiLng = null;
    public int $newLokasiRadius = 100;
    public bool $newLokasiSemua = true;
    public bool $newLokasiWajib = false;
    public ?string $newLokasiMulai = null;
    public ?string $newLokasiSelesai = null;
    public ?string $newLokasiJamMulai = null;
    public ?string $newLokasiJamSelesai = null;

    public function mount()
    {
        /** @var User|null $user */
        $user = Auth::user();

        // Keamanan: Hanya Super Admin dan Admin Dinas yang diizinkan
        if (! $user || ! $user->hasAnyRole(['super_admin', 'admin'])) {
            session()->flash('notify', [
                'type' => 'error',
                'title' => 'Akses Terbatas',
                'message' => 'Halaman Pengaturan Lokasi & Peta hanya dapat diakses oleh Administrator Dinas / Superadmin.',
            ]);

            return redirect()->route('mobile.absensi');
        }

        $pengaturan = PengaturanAplikasi::getPengaturan();

        $this->latitude_kantor = (float) ($pengaturan->latitude_kantor ?? -0.669817);
        $this->longitude_kantor = (float) ($pengaturan->longitude_kantor ?? 100.927543);
        $this->radius_meter = (int) ($pengaturan->radius_meter ?? 25);
        $this->alamat_kantor = (string) ($pengaturan->alamat_kantor ?? 'Kantor Dinas');
        $this->nama_dinas = (string) ($pengaturan->nama_dinas ?? $pengaturan->sub_nama ?? 'Dinas Lingkungan Hidup');
        $this->mode_simulasi = (bool) ($pengaturan->mode_simulasi ?? session('mode_simulasi_absensi', false));
    }

    public function simpanLokasi()
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'admin'])) {
            abort(403);
        }

        $this->validate([
            'latitude_kantor' => 'required|numeric|between:-90,90',
            'longitude_kantor' => 'required|numeric|between:-180,180',
            'radius_meter' => 'required|integer|min:1|max:5000',
            'alamat_kantor' => 'nullable|string|max:500',
        ]);

        $pengaturan = PengaturanAplikasi::first();
        if (! $pengaturan) {
            $pengaturan = new PengaturanAplikasi();
        }

        $pengaturan->latitude_kantor = $this->latitude_kantor;
        $pengaturan->longitude_kantor = $this->longitude_kantor;
        $pengaturan->radius_meter = $this->radius_meter;
        $pengaturan->mode_simulasi = $this->mode_simulasi;
        $pengaturan->simulasi_jam_aktif = $this->mode_simulasi ? ($this->simulasi_jam_aktif ?: null) : null;
        if (! empty($this->alamat_kantor)) {
            $pengaturan->alamat_kantor = $this->alamat_kantor;
            \App\Models\Instansi::first()?->updateQuietly(['alamat' => $this->alamat_kantor]);
        }
        $pengaturan->save();

        // Simpan preferensi mode simulasi admin ke sesi
        session(['mode_simulasi_absensi' => $this->mode_simulasi]);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Lokasi Berhasil Disimpan!',
            'message' => "Titik kantor ({$this->latitude_kantor}, {$this->longitude_kantor}) dengan radius {$this->radius_meter} meter telah aktif secara terpadu.",
        ]);

        $this->redirect(route('mobile.absensi'), navigate: true);
    }

    public function kembalikanTitikAsli()
    {
        $this->latitude_kantor = -0.669817;
        $this->longitude_kantor = 100.927543;
        $this->radius_meter = 25;
        $this->simpanLokasi();
        $this->dispatch('radius-updated', radius: 25);
    }

    public function setRadius(int $radius)
    {
        $this->radius_meter = $radius;
        $this->dispatch('radius-updated', radius: $radius);
    }

    public function toggleSimulasi()
    {
        $this->mode_simulasi = ! $this->mode_simulasi;
        session(['mode_simulasi_absensi' => $this->mode_simulasi]);

        $this->dispatch('mode-simulasi-updated', active: $this->mode_simulasi);
        $this->dispatch('notify', [
            'type' => 'info',
            'title' => $this->mode_simulasi ? 'Mode Simulasi Aktif' : 'Mode Simulasi Nonaktif',
            'message' => $this->mode_simulasi
                ? 'Presensi dapat dilakukan bebas lokasi untuk pengujian admin.'
                : 'Pemeriksaan radius geofencing aktif kembali normal.',
        ]);
    }

    public function toggleLokasiAktif(int $id): void
    {
        $loc = LokasiAbsen::find($id);
        if (! $loc) {
            return;
        }
        $loc->update(['aktif' => ! $loc->aktif]);
    }

    public function toggleLokasiSemua(int $id): void
    {
        $loc = LokasiAbsen::find($id);
        if (! $loc) {
            return;
        }
        $loc->update(['untuk_semua_pegawai' => ! $loc->untuk_semua_pegawai]);
    }

    public function toggleLokasiWajib(int $id): void
    {
        $loc = LokasiAbsen::find($id);
        if (! $loc) {
            return;
        }
        $loc->update(['wajib_di_lokasi' => ! $loc->wajib_di_lokasi]);
    }

    public function simpanTanggalLokasiById(
        int $id,
        ?string $mulai = null,
        ?string $selesai = null,
        ?int $radius = null,
        ?string $jamMulai = null,
        ?string $jamSelesai = null
    ): void {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'admin']), 403);

        $loc = LokasiAbsen::find($id);
        if (! $loc) {
            return;
        }

        $payload = [
            'tanggal_mulai' => $mulai ?: null,
            'tanggal_selesai' => $selesai ?: null,
        ];
        if ($radius !== null && $radius >= 10 && $radius <= 5000) {
            $payload['radius_meter'] = $radius;
        }

        if (func_num_args() >= 5) {
            $normJamMulai = $jamMulai ? substr(trim($jamMulai), 0, 5) : null;
            $normJamSelesai = $jamSelesai ? substr(trim($jamSelesai), 0, 5) : null;

            if ($normJamMulai !== null && $normJamSelesai !== null && $normJamSelesai < $normJamMulai) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'title' => 'Jam Tidak Valid',
                    'message' => 'Jam selesai tidak boleh sebelum jam mulai.',
                ]);

                return;
            }

            $payload['jam_mulai'] = $normJamMulai;
            $payload['jam_selesai'] = $normJamSelesai;
        }

        $loc->update($payload);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Lokasi Diperbarui',
            'message' => "Jadwal berlaku {$loc->nama} berhasil disimpan.",
        ]);
    }

    public function bukaEditTanggal(int $id): void
    {
        if ($this->editingTanggalLokasiId === $id) {
            $this->editingTanggalLokasiId = null;
            return;
        }

        $loc = LokasiAbsen::find($id);
        if (! $loc) {
            return;
        }

        $this->editingTanggalLokasiId = $id;
        $this->editTanggalMulai = $loc->tanggal_mulai?->format('Y-m-d');
        $this->editTanggalSelesai = $loc->tanggal_selesai?->format('Y-m-d');
    }

    public function simpanTanggalLokasi(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'admin']), 403);

        $this->validate([
            'editTanggalMulai' => 'nullable|date',
            'editTanggalSelesai' => 'nullable|date|after_or_equal:editTanggalMulai',
        ]);

        $loc = LokasiAbsen::find($this->editingTanggalLokasiId);
        if (! $loc) {
            return;
        }

        $loc->update([
            'tanggal_mulai' => $this->editTanggalMulai ?: null,
            'tanggal_selesai' => $this->editTanggalSelesai ?: null,
        ]);

        $this->editingTanggalLokasiId = null;
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Tanggal Lokasi Diperbarui',
            'message' => "Jadwal berlaku {$loc->nama} berhasil disimpan.",
        ]);
    }

    public function tambahLokasiAbsen(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'admin']), 403);

        $this->validate([
            'newLokasiNama' => 'required|string|max:120',
            'newLokasiLat' => 'required|numeric|between:-90,90',
            'newLokasiLng' => 'required|numeric|between:-180,180',
            'newLokasiRadius' => 'required|integer|min:10|max:5000',
            'newLokasiMulai' => 'nullable|date',
            'newLokasiSelesai' => 'nullable|date|after_or_equal:newLokasiMulai',
            'newLokasiJamMulai' => 'nullable|date_format:H:i',
            'newLokasiJamSelesai' => 'nullable|date_format:H:i|after_or_equal:newLokasiJamMulai',
        ], [
            'newLokasiNama.required' => 'Nama lokasi wajib diisi.',
            'newLokasiLat.required' => 'Latitude wajib diisi.',
            'newLokasiLat.between' => 'Latitude harus antara -90 sampai 90.',
            'newLokasiLng.required' => 'Longitude wajib diisi.',
            'newLokasiLng.between' => 'Longitude harus antara -180 sampai 180.',
            'newLokasiRadius.required' => 'Radius wajib diisi.',
            'newLokasiRadius.min' => 'Radius minimal 10 meter.',
            'newLokasiRadius.max' => 'Radius maksimal 5000 meter.',
            'newLokasiSelesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'newLokasiJamSelesai.after_or_equal' => 'Jam selesai tidak boleh sebelum jam mulai.',
        ]);

        LokasiAbsen::create([
            'nama' => trim($this->newLokasiNama),
            'latitude' => $this->newLokasiLat,
            'longitude' => $this->newLokasiLng,
            'radius_meter' => $this->newLokasiRadius,
            'untuk_semua_pegawai' => $this->newLokasiSemua,
            'wajib_di_lokasi' => $this->newLokasiWajib,
            'aktif' => true,
            'tanggal_mulai' => $this->newLokasiMulai ?: null,
            'tanggal_selesai' => $this->newLokasiSelesai ?: null,
            'jam_mulai' => $this->newLokasiJamMulai ?: null,
            'jam_selesai' => $this->newLokasiJamSelesai ?: null,
        ]);

        $this->reset(['newLokasiNama', 'newLokasiLat', 'newLokasiLng', 'newLokasiMulai', 'newLokasiSelesai', 'newLokasiJamMulai', 'newLokasiJamSelesai']);
        $this->newLokasiRadius = 100;
        $this->newLokasiSemua = true;
        $this->newLokasiWajib = false;

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Lokasi Ditambahkan',
            'message' => 'Lokasi absen baru berhasil disimpan.',
        ]);
    }

    public function editLokasiPegawai(int $id): void
    {
        if ($this->editingLokasiId === $id) {
            $this->editingLokasiId = null;
            $this->editingUserIds = [];
            return;
        }

        $loc = LokasiAbsen::with('users:id')->find($id);
        if (! $loc) {
            return;
        }
        $this->editingLokasiId = $id;
        $this->editingUserIds = $loc->users->pluck('id')->all();
    }

    public function simpanLokasiPegawai(): void
    {
        if (! $this->editingLokasiId) {
            return;
        }
        $loc = LokasiAbsen::find($this->editingLokasiId);
        if (! $loc) {
            return;
        }
        $loc->users()->sync(array_map('intval', $this->editingUserIds));
        $this->editingLokasiId = null;
        $this->editingUserIds = [];

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Tersimpan',
            'message' => "Daftar pegawai untuk {$loc->nama} berhasil diperbarui.",
        ]);
    }

    public function simpanKoordinatLokasi(int $id, float $lat, float $lng, int $radius): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'admin']), 403);

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || $radius < 10 || $radius > 5000) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Data Tidak Valid',
                'message' => 'Koordinat atau radius di luar batas yang diizinkan.',
            ]);

            return;
        }

        $loc = LokasiAbsen::find($id);
        if (! $loc) {
            return;
        }

        $loc->update([
            'latitude' => round($lat, 7),
            'longitude' => round($lng, 7),
            'radius_meter' => $radius,
        ]);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Titik Lokasi Disimpan',
            'message' => "Koordinat dan radius {$loc->nama} berhasil diperbarui.",
        ]);
    }

    public function render()
    {
        return view('livewire.mobile.pengaturan-lokasi', [
            'lokasiTambahan' => LokasiAbsen::query()->with(['users:id,name'])->withCount('users')->orderBy('id')->get(),
            'daftarPegawai' => User::query()->bukanSuperAdmin()->where('aktif', true)->orderBy('id')->get(['id', 'name', 'bidang_id']),
        ]);
    }
}

