<?php

declare(strict_types=1);

namespace App\Livewire\Mobile;

use App\Models\DinasLuar as DinasLuarModel;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.mobile')]
#[Title('Dinas Luar - SAKTI Mobile')]
class DinasLuar extends Component
{
    use WithFileUploads;

    public string $activeTab = 'saya';
    public string $statusFilter = 'semua';

    public bool $showForm = false;
    public ?int $editingId = null;
    public ?string $existingFilePath = null;

    /** @var array<int, int|string> */
    public array $pegawai_ids = [];
    public string $searchPegawai = '';
    public string $tujuan = '';
    public string $kegiatan = '';
    public string $tanggal_mulai = '';
    public string $tanggal_selesai = '';
    public string $nomor_surat_tugas = '';
    public string $keterangan = '';
    /** @var array<int, string> */
    public array $laporan_poin = [''];

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $file_surat_tugas = null;
    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $foto_kegiatan_uploads = [];
    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $foto_baru = [];
    /** @var array<int, string> */
    public array $existingFotos = [];

    public ?int $rejectingId = null;
    public string $catatan_verifikasi = '';

    public ?int $laporanTargetId = null;
    /** @var array<int, string> */
    public array $modal_laporan_poin = [''];
    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $modal_foto_uploads = [];
    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $modal_foto_baru = [];
    /** @var array<int, string> */
    public array $modal_existing_fotos = [];

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        if (DinasLuarModel::canViewAll($user) && request()->query('tab') === 'verifikasi') {
            $this->activeTab = 'verifikasi';
        }

        $today = now()->toDateString();
        $this->tanggal_mulai = $today;
        $this->tanggal_selesai = $today;
        $this->pegawai_ids = [(int) $user->id];
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function setFilter(string $status): void
    {
        $this->statusFilter = $status;
    }

    public function bukaForm(?int $id = null): void
    {
        /** @var User $user */
        $user = Auth::user();
        $this->resetValidation();
        $this->file_surat_tugas = null;
        $this->foto_kegiatan_uploads = [];
        $this->foto_baru = [];
        $this->searchPegawai = '';

        if ($id) {
            $record = DinasLuarModel::findOrFail($id);
            $canEdit = ((int) $record->created_by === (int) $user->id && $record->status === 'menunggu')
                || DinasLuarModel::canVerify($user);

            if (! $canEdit) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'title' => 'Tidak Diizinkan',
                    'message' => 'Data dinas luar yang sudah diverifikasi tidak dapat diubah.',
                ]);
                return;
            }

            $this->editingId = $record->id;
            $this->existingFilePath = $record->file_surat_tugas;
            $this->pegawai_ids = array_map('intval', $record->pegawai_ids ?? []);
            $this->tujuan = (string) $record->tujuan;
            $this->kegiatan = (string) ($record->kegiatan ?? '');
            $this->tanggal_mulai = $record->tanggal_mulai?->toDateString() ?? now()->toDateString();
            $this->tanggal_selesai = $record->tanggal_selesai?->toDateString() ?? $this->tanggal_mulai;
            $this->nomor_surat_tugas = (string) ($record->nomor_surat_tugas ?? '');
            $this->keterangan = (string) ($record->keterangan ?? '');
            $this->laporan_poin = $this->parseLaporanPoin($record->laporan_hasil);
            $this->existingFotos = array_values($record->foto_kegiatan ?? []);
        } else {
            $today = now()->toDateString();
            $this->editingId = null;
            $this->existingFilePath = null;
            $this->pegawai_ids = [(int) $user->id];
            $this->tujuan = '';
            $this->kegiatan = '';
            $this->tanggal_mulai = $today;
            $this->tanggal_selesai = $today;
            $this->nomor_surat_tugas = '';
            $this->keterangan = '';
            $this->laporan_poin = [''];
            $this->existingFotos = [];
        }

        $this->showForm = true;
    }

    public function tutupForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function updatedPegawaiIds(): void
    {
        $this->pegawai_ids = array_values(array_unique(array_map('intval', $this->pegawai_ids)));
    }

    public function hapusPegawaiPilihan(int $id): void
    {
        $this->pegawai_ids = array_values(array_filter(
            array_map('intval', $this->pegawai_ids),
            fn (int $pid) => $pid !== $id
        ));
    }

    public function updatedFotoBaru(): void
    {
        $this->appendUploadedPhotos($this->foto_baru, $this->existingFotos, $this->foto_kegiatan_uploads, 'foto_kegiatan_uploads');
        $this->foto_baru = [];
    }

    public function updatedModalFotoBaru(): void
    {
        $this->appendUploadedPhotos($this->modal_foto_baru, $this->modal_existing_fotos, $this->modal_foto_uploads, 'modal_foto_uploads');
        $this->modal_foto_baru = [];
    }

    /**
     * @param  array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile>  $incoming
     * @param  array<int, string>  $existing
     * @param  array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile>  $target
     */
    private function appendUploadedPhotos(array $incoming, array $existing, array &$target, string $errorField): void
    {
        $this->resetErrorBag($errorField);
        $sisaSlot = max(0, 5 - count($existing) - count($target));

        if ($sisaSlot <= 0) {
            $this->addError($errorField, 'Maksimal 5 foto kegiatan.');
            return;
        }

        if (count($incoming) > $sisaSlot) {
            $this->addError($errorField, "Maksimal 5 foto kegiatan. Hanya {$sisaSlot} foto tambahan yang dapat dimasukkan.");
        }

        foreach (array_slice($incoming, 0, $sisaSlot) as $file) {
            $target[] = $file;
        }
    }

    public function updatedTanggalMulai(): void
    {
        if ($this->tanggal_mulai && (! $this->tanggal_selesai || $this->tanggal_selesai < $this->tanggal_mulai)) {
            $this->tanggal_selesai = $this->tanggal_mulai;
        }
    }

    public function simpan(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $fileRule = ($this->editingId && $this->existingFilePath)
            ? ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']
            : ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

        $validated = $this->validate([
            'pegawai_ids' => ['required', 'array', 'min:1'],
            'pegawai_ids.*' => ['integer', 'exists:users,id'],
            'tujuan' => ['required', 'string', 'max:255'],
            'kegiatan' => ['nullable', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'nomor_surat_tugas' => ['nullable', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file_surat_tugas' => $fileRule,
            'foto_kegiatan_uploads' => ['nullable', 'array', 'max:5'],
            'foto_kegiatan_uploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'pegawai_ids.required' => 'Pilih minimal satu pegawai yang berangkat dinas luar.',
            'pegawai_ids.min' => 'Pilih minimal satu pegawai yang berangkat dinas luar.',
            'tujuan.required' => 'Tujuan dinas luar wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'file_surat_tugas.required' => 'File Surat Tugas wajib diunggah.',
            'file_surat_tugas.mimes' => 'Format Surat Tugas harus PDF, JPG, atau PNG.',
            'file_surat_tugas.max' => 'Ukuran file Surat Tugas maksimal 5MB.',
            'foto_kegiatan_uploads.max' => 'Maksimal 5 foto kegiatan.',
            'foto_kegiatan_uploads.*.image' => 'File foto kegiatan harus berupa gambar.',
            'foto_kegiatan_uploads.*.max' => 'Ukuran awal tiap foto maksimal 10MB.',
        ]);

        $totalFotos = count($this->existingFotos) + count($this->foto_kegiatan_uploads);
        if ($totalFotos > 5) {
            $this->addError('foto_kegiatan_uploads', 'Total foto kegiatan maksimal 5 foto.');
            return;
        }

        $filePath = $this->existingFilePath;
        if ($this->file_surat_tugas) {
            if ($this->existingFilePath && Storage::disk('public')->exists($this->existingFilePath)) {
                Storage::disk('public')->delete($this->existingFilePath);
            }
            $filePath = $this->file_surat_tugas->store('dinas-luar/surat-tugas', 'public');
        }

        $fotoPaths = $this->existingFotos;
        foreach ($this->foto_kegiatan_uploads as $foto) {
            $fotoPaths[] = DinasLuarModel::compressAndStorePhoto($foto);
        }

        $pegawaiIds = array_values(array_unique(array_map('intval', $validated['pegawai_ids'])));
        $laporanHasil = $this->formatLaporanHasil($this->laporan_poin);

        if ($this->editingId) {
            $record = DinasLuarModel::findOrFail($this->editingId);
            $record->update([
                'pegawai_ids' => $pegawaiIds,
                'tujuan' => trim($validated['tujuan']),
                'kegiatan' => filled($validated['kegiatan']) ? trim($validated['kegiatan']) : null,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'nomor_surat_tugas' => filled($validated['nomor_surat_tugas']) ? trim($validated['nomor_surat_tugas']) : null,
                'keterangan' => filled($validated['keterangan']) ? trim($validated['keterangan']) : null,
                'laporan_hasil' => $laporanHasil,
                'foto_kegiatan' => $fotoPaths,
                'file_surat_tugas' => $filePath,
            ]);

            if ($record->status === 'disetujui') {
                $record->sinkronkanKeAbsensiHarian();
            }

            $pesan = 'Data dinas luar berhasil diperbarui.';
        } else {
            $record = DinasLuarModel::create([
                'created_by' => $user->id,
                'pegawai_ids' => $pegawaiIds,
                'tujuan' => trim($validated['tujuan']),
                'kegiatan' => filled($validated['kegiatan']) ? trim($validated['kegiatan']) : null,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'nomor_surat_tugas' => filled($validated['nomor_surat_tugas']) ? trim($validated['nomor_surat_tugas']) : null,
                'keterangan' => filled($validated['keterangan']) ? trim($validated['keterangan']) : null,
                'laporan_hasil' => $laporanHasil,
                'foto_kegiatan' => $fotoPaths,
                'file_surat_tugas' => $filePath,
                'status' => 'menunggu',
            ]);

            $record->kirimNotifikasiBaru();
            $pesan = 'Data dinas luar & surat tugas berhasil ditambahkan. Menunggu verifikasi pengelola absen.';
        }

        $this->showForm = false;
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Berhasil Disimpan',
            'message' => $pesan,
        ]);
    }

    public function tambahPoinLaporan(bool $modal = false): void
    {
        if ($modal) {
            $this->modal_laporan_poin[] = '';
        } else {
            $this->laporan_poin[] = '';
        }
    }

    public function hapusPoinLaporan(int $index, bool $modal = false): void
    {
        $target = $modal ? $this->modal_laporan_poin : $this->laporan_poin;
        unset($target[$index]);
        $target = array_values($target);

        if (empty($target)) {
            $target = [''];
        }

        if ($modal) {
            $this->modal_laporan_poin = $target;
        } else {
            $this->laporan_poin = $target;
        }
    }

    public function bukaModalLaporan(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();
        $record = DinasLuarModel::findOrFail($id);

        if (! $record->isInvolved($user) && ! DinasLuarModel::canVerify($user)) {
            abort(403);
        }

        $this->laporanTargetId = $record->id;
        $this->modal_laporan_poin = $this->parseLaporanPoin($record->laporan_hasil);
        $this->modal_existing_fotos = array_values($record->foto_kegiatan ?? []);
        $this->modal_foto_uploads = [];
        $this->modal_foto_baru = [];
        $this->resetValidation(['modal_laporan_poin', 'modal_foto_uploads']);
    }

    public function tutupModalLaporan(): void
    {
        $this->laporanTargetId = null;
        $this->modal_laporan_poin = [''];
        $this->modal_existing_fotos = [];
        $this->modal_foto_uploads = [];
        $this->modal_foto_baru = [];
    }

    public function hapusFoto(int $index, bool $modal = false): void
    {
        $list = $modal ? $this->modal_existing_fotos : $this->existingFotos;
        $path = $list[$index] ?? null;

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        unset($list[$index]);
        $list = array_values($list);

        if ($modal) {
            $this->modal_existing_fotos = $list;
            if ($this->laporanTargetId) {
                DinasLuarModel::whereKey($this->laporanTargetId)->update(['foto_kegiatan' => $list]);
            }
        } else {
            $this->existingFotos = $list;
        }
    }

    public function hapusUploadFoto(int $index, bool $modal = false): void
    {
        $uploads = $modal ? $this->modal_foto_uploads : $this->foto_kegiatan_uploads;
        unset($uploads[$index]);
        $uploads = array_values($uploads);

        if ($modal) {
            $this->modal_foto_uploads = $uploads;
        } else {
            $this->foto_kegiatan_uploads = $uploads;
        }
    }

    public function simpanLaporanHasil(): void
    {
        /** @var User $user */
        $user = Auth::user();
        if (! $this->laporanTargetId) {
            return;
        }

        $record = DinasLuarModel::findOrFail($this->laporanTargetId);
        if (! $record->isInvolved($user) && ! DinasLuarModel::canVerify($user)) {
            abort(403);
        }

        $this->validate([
            'modal_foto_uploads' => ['nullable', 'array', 'max:5'],
            'modal_foto_uploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'modal_foto_uploads.max' => 'Maksimal 5 foto kegiatan.',
            'modal_foto_uploads.*.image' => 'File foto kegiatan harus berupa gambar.',
            'modal_foto_uploads.*.max' => 'Ukuran awal tiap foto maksimal 10MB.',
        ]);

        if ((count($this->modal_existing_fotos) + count($this->modal_foto_uploads)) > 5) {
            $this->addError('modal_foto_uploads', 'Total foto kegiatan maksimal 5 foto.');
            return;
        }

        $formatted = $this->formatLaporanHasil($this->modal_laporan_poin);
        if (blank($formatted) && empty($this->modal_existing_fotos) && empty($this->modal_foto_uploads)) {
            $this->addError('modal_laporan_poin', 'Isi minimal satu poin laporan atau unggah foto kegiatan.');
            return;
        }

        $fotoPaths = $this->modal_existing_fotos;
        foreach ($this->modal_foto_uploads as $foto) {
            $fotoPaths[] = DinasLuarModel::compressAndStorePhoto($foto);
        }

        $record->update([
            'laporan_hasil' => $formatted,
            'foto_kegiatan' => $fotoPaths,
        ]);
        $this->tutupModalLaporan();

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Laporan & Foto Disimpan',
            'message' => 'Laporan hasil perjalanan dinas dan foto kegiatan berhasil disimpan.',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function parseLaporanPoin(?string $text): array
    {
        if (blank($text)) {
            return [''];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $cleaned = array_values(array_filter(array_map(
            fn (string $line): string => trim((string) preg_replace('/^\d+[\.\)]\s*/', '', trim($line))),
            $lines
        ), fn (string $line): bool => $line !== ''));

        return ! empty($cleaned) ? $cleaned : [''];
    }

    /**
     * @param  array<int, string>  $poins
     */
    private function formatLaporanHasil(array $poins): ?string
    {
        $items = array_values(array_filter(array_map(
            fn ($item): string => trim((string) preg_replace('/^\d+[\.\)]\s*/', '', trim((string) $item))),
            $poins
        ), fn (string $item): bool => $item !== ''));

        if (empty($items)) {
            return null;
        }

        $numbered = [];
        foreach ($items as $idx => $line) {
            $numbered[] = ($idx + 1) . '. ' . $line;
        }

        return implode("\n", $numbered);
    }

    public function setujui(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();
        if (! DinasLuarModel::canVerify($user)) {
            abort(403);
        }

        $record = DinasLuarModel::findOrFail($id);
        $record->verifikasi($user, true);

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Dinas Luar Diverifikasi',
            'message' => 'Jadwal dinas luar disetujui dan otomatis tercatat pada absensi harian pegawai.',
        ]);
    }

    public function bukaModalTolak(int $id): void
    {
        $this->rejectingId = $id;
        $this->catatan_verifikasi = '';
        $this->resetValidation('catatan_verifikasi');
    }

    public function tutupModalTolak(): void
    {
        $this->rejectingId = null;
        $this->catatan_verifikasi = '';
    }

    public function tolak(): void
    {
        /** @var User $user */
        $user = Auth::user();
        if (! DinasLuarModel::canVerify($user) || ! $this->rejectingId) {
            abort(403);
        }

        $this->validate([
            'catatan_verifikasi' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'catatan_verifikasi.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $record = DinasLuarModel::findOrFail($this->rejectingId);
        $record->verifikasi($user, false, $this->catatan_verifikasi);

        $this->tutupModalTolak();
        $this->dispatch('notify', [
            'type' => 'warning',
            'title' => 'Dinas Luar Ditolak',
            'message' => 'Data dinas luar telah ditolak.',
        ]);
    }

    public function hapus(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();
        $record = DinasLuarModel::findOrFail($id);

        $canDelete = ((int) $record->created_by === (int) $user->id && $record->status === 'menunggu')
            || DinasLuarModel::canVerify($user);

        if (! $canDelete) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Tidak Dapat Dihapus',
                'message' => 'Data dinas luar yang sudah diverifikasi tidak dapat dihapus.',
            ]);
            return;
        }

        $record->delete();
        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Berhasil Dihapus',
            'message' => 'Data dinas luar telah dihapus.',
        ]);
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $canVerify = DinasLuarModel::canVerify($user);
        $canViewAll = DinasLuarModel::canViewAll($user);

        $query = DinasLuarModel::with(['creator', 'verifier'])
            ->latest('tanggal_mulai')
            ->latest('id');

        if (! $canViewAll || $this->activeTab === 'saya') {
            $userId = (int) $user->id;
            $query->where(function ($q) use ($userId) {
                $q->where('created_by', $userId)
                    ->orWhereJsonContains('pegawai_ids', $userId);
            });
        }

        if ($this->statusFilter !== 'semua') {
            $query->where('status', $this->statusFilter);
        }

        $items = $query->limit(50)->get();

        $allPegawaiIds = $items->pluck('pegawai_ids')
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $pegawaiMap = $allPegawaiIds->isNotEmpty()
            ? User::with('bidang')->whereIn('id', $allPegawaiIds)->get()->keyBy('id')
            : collect();

        $countMenunggu = $canVerify
            ? DinasLuarModel::where('status', 'menunggu')->count()
            : 0;

        $daftarPegawai = $this->showForm
            ? User::query()
                ->bukanSuperAdmin()
                ->where('aktif', true)
                ->when(filled($this->searchPegawai), fn ($q) => $q->where('name', 'like', '%' . trim($this->searchPegawai) . '%'))
                ->orderBy('name')
                ->get(['id', 'name', 'nip', 'bidang_id'])
            : collect();

        $selectedIds = array_values(array_unique(array_map('intval', $this->pegawai_ids)));
        $selectedPegawaiList = ($this->showForm && ! empty($selectedIds))
            ? User::query()->whereIn('id', $selectedIds)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.mobile.dinas-luar', [
            'items' => $items,
            'pegawaiMap' => $pegawaiMap,
            'canVerify' => $canVerify,
            'canViewAll' => $canViewAll,
            'countMenunggu' => $countMenunggu,
            'daftarPegawai' => $daftarPegawai,
            'selectedPegawaiList' => $selectedPegawaiList,
            'selectedIds' => $selectedIds,
        ]);
    }
}
