<?php

declare(strict_types=1);

namespace App\Livewire\Mobile\SuratTugas;

use App\Enums\Eselon;
use App\Models\SuratTugas;
use App\Models\User;
use App\Services\GoogleDriveEvidenceService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('components.layouts.mobile')]
#[Title('Surat Tugas - SAKTI Mobile')]
class Index extends Component
{
    use WithFileUploads;

    public ?int $selectedId = null;

    public string $activeTab = 'daftar';

    public string $filterJenis = 'semua';

    public string $filterIkut = 'semua';

    public string $searchPegawai = '';

    public $fotoDrive = null;

    public ?int $uploadSuratId = null;

    public string $driveFolderKey = 'umum';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $stId = request()->query('surat_tugas_id');
        if ($stId && ! SuratTugas::whereKey($stId)->exists()) {
            $this->dispatch('notify', type: 'warning', title: 'Surat Tugas Tidak Ditemukan', message: 'Surat tugas yang dimaksud sudah tidak ada atau telah dihapus.');
        }
    }

    public function showDetail(int $id): void
    {
        $this->selectedId = $id;
        $surat = SuratTugas::find($id);
        $this->driveFolderKey = $surat
            ? GoogleDriveEvidenceService::detectSuratTugasFolderKey((string) $surat->nama_kegiatan)
            : 'umum';
    }

    public function closeDetail(): void
    {
        $this->selectedId = null;
    }

    public function hapus(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canManageSuratTugas(), 403);

        $surat = SuratTugas::find($id);
        if (! $surat) {
            return;
        }

        if ($surat->status === 'terbit' && ! $user->hasAnyRole(['super_admin', 'superadmin', 'admin'])) {
            $this->dispatch('notify', type: 'warning', title: 'Tidak Dapat Dihapus', message: 'Surat tugas yang sudah terbit hanya dapat dihapus oleh Admin/Superadmin.');
            return;
        }

        $surat->pegawais()->detach();
        $surat->delete();

        if ($this->selectedId === $id) {
            $this->selectedId = null;
        }

        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: 'Surat tugas berhasil dihapus.');
    }

    public function kirim(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canManageSuratTugas(), 403);

        $surat = SuratTugas::find($id);
        if (! $surat || in_array($surat->status, ['diajukan', 'terbit'], true)) {
            return;
        }

        $isResubmit = $surat->status === 'koreksi' || filled($surat->catatan_koreksi);
        $surat->update(['status' => 'diajukan']);
        $surat->kirimNotifikasiPengajuan();
        $this->dispatch(
            'notify',
            type: 'success',
            title: $isResubmit ? 'Surat Tugas Diajukan Kembali' : 'Surat Tugas Dikirim',
            message: $isResubmit
                ? 'Surat tugas yang diperbaiki telah diajukan kembali ke pimpinan/penandatangan.'
                : 'Permohonan persetujuan surat tugas telah dikirim ke pimpinan/penandatangan.'
        );
    }

    public function updatedFotoDrive(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $suratId = $this->uploadSuratId ?: $this->selectedId;
        if (! $user || ! $suratId || ! $this->fotoDrive) {
            return;
        }

        $boleh = $user->canManageSuratTugas() || filled($user->jabatan_tim_kreatif);
        abort_unless($boleh, 403);

        $this->validate([
            'fotoDrive' => 'image|max:10240',
        ], [
            'fotoDrive.image' => 'File dokumentasi harus berupa foto/gambar.',
            'fotoDrive.max' => 'Ukuran foto maksimal 10 MB.',
        ]);

        $surat = SuratTugas::find($suratId);
        if (! $surat) {
            return;
        }

        try {
            $tahun = (string) ($surat->tanggal_mulai?->year ?? now()->year);
            $label = $surat->nomor_surat ?: $surat->nama_kegiatan;
            $folderKey = array_key_exists($this->driveFolderKey, GoogleDriveEvidenceService::SURAT_TUGAS_DRIVE_FOLDERS)
                ? $this->driveFolderKey
                : GoogleDriveEvidenceService::detectSuratTugasFolderKey((string) $surat->nama_kegiatan);
            $folderLabel = GoogleDriveEvidenceService::SURAT_TUGAS_DRIVE_FOLDERS[$folderKey]['label'];
            $url = GoogleDriveEvidenceService::uploadSuratTugasPhoto($user, $this->fotoDrive, (string) $label, $tahun, $folderKey);

            $list = is_array($surat->dokumentasi_drive) ? $surat->dokumentasi_drive : [];
            $list[] = [
                'url' => $url,
                'name' => $this->fotoDrive->getClientOriginalName() ?: ('Foto ' . (count($list) + 1)),
                'folder' => $folderLabel,
                'uploaded_by' => $user->name,
                'user_id' => $user->id,
                'uploaded_at' => now()->format('d/m/Y H:i'),
            ];
            $surat->update(['dokumentasi_drive' => $list]);

            $this->reset(['fotoDrive']);
            $this->selectedId = $surat->id;
            $this->dispatch('notify', type: 'success', title: 'Foto Masuk Google Drive', message: "Foto dokumentasi berhasil diunggah ke folder {$folderLabel}.");
        } catch (Throwable $e) {
            $this->reset(['fotoDrive']);
            $this->dispatch('notify', type: 'error', title: 'Gagal Unggah Drive', message: $e->getMessage());
        }
    }

    public function hapusFotoDrive(int $suratId, int $index): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $surat = SuratTugas::find($suratId);
        if (! $user || ! $surat || ! is_array($surat->dokumentasi_drive) || ! isset($surat->dokumentasi_drive[$index])) {
            return;
        }

        $item = $surat->dokumentasi_drive[$index];
        $isOwner = (int) ($item['user_id'] ?? 0) === (int) $user->id;
        abort_unless($isOwner || $user->canManageSuratTugas(), 403);

        $list = $surat->dokumentasi_drive;
        array_splice($list, $index, 1);
        $surat->update(['dokumentasi_drive' => array_values($list)]);
        $this->dispatch('notify', type: 'success', title: 'Foto Dihapus', message: 'Tautan foto dihapus dari daftar dokumentasi Surat Tugas.');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $query = SuratTugas::query()
            ->with(['pegawais:id,name'])
            ->latest('id');

        if (! $user->canManageSuratTugas()) {
            $query->where(function ($q) use ($user): void {
                    $q->whereHas('pegawais', fn ($p) => $p->where('users.id', $user->id))
                        ->orWhereJsonContains('penanggung_jawab_ids', $user->id)
                        ->orWhereJsonContains('koordinator_acara_ids', $user->id)
                        ->orWhere('penanggung_jawab_id', $user->id);
                    if (filled($user->jabatan_tim_kreatif)) {
                        $q->orWhere('status', 'terbit');
                    }
                });
        }

        $countSemua = (clone $query)->count();
        $countTimKreatif = (clone $query)->where('nomor_surat', 'like', '%/TK/%')->count();
        $countBiasa = $countSemua - $countTimKreatif;

        if ($this->filterJenis === 'tim_kreatif') {
            $query->where('nomor_surat', 'like', '%/TK/%');
        } elseif ($this->filterJenis === 'biasa') {
            $query->where(function ($q): void {
                $q->whereNull('nomor_surat')->orWhere('nomor_surat', 'not like', '%/TK/%');
            });
        }

        $suratTugasList = $query->simplePaginate(15);
        $selectedSurat = $this->selectedId
            ? $suratTugasList->firstWhere('id', $this->selectedId)
            : null;

        $stats = SuratTugas::query()
            ->where('status', 'terbit')
            ->where(function ($q) use ($user): void {
                $q->whereHas('pegawais', fn ($p) => $p->where('users.id', $user->id))
                    ->orWhereJsonContains('penanggung_jawab_ids', $user->id)
                    ->orWhereJsonContains('koordinator_acara_ids', $user->id)
                    ->orWhere('penanggung_jawab_id', $user->id);
            })
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN MONTH(tanggal_mulai) = ? AND YEAR(tanggal_mulai) = ? THEN 1 ELSE 0 END), 0) as bulan_ini', [
                now()->month,
                now()->year,
            ])
            ->first();

        $myTotalTerbit = (int) ($stats->total ?? 0);
        $myBulanIni = (int) ($stats->bulan_ini ?? 0);

        $rekapKeikutsertaan = collect();
        $belumPernahCount = 0;
        $sudahIkutCount = 0;

        if ($user->canManageSuratTugas()) {
            $countsByUser = \Illuminate\Support\Facades\DB::table('surat_tugas_user as stu')
                ->join('surat_tugas as st', 'st.id', '=', 'stu.surat_tugas_id')
                ->where('st.status', 'terbit')
                ->whereNull('st.deleted_at')
                ->whereYear('st.tanggal_mulai', now()->year)
                ->whereMonth('st.tanggal_mulai', now()->month)
                ->selectRaw('stu.user_id, COUNT(*) as total_ikut, MAX(st.tanggal_mulai) as terakhir_ikut')
                ->groupBy('stu.user_id')
                ->get()
                ->keyBy('user_id');

            $semuaPegawai = User::query()
                ->bukanSuperAdmin()
                ->where('aktif', true)
                ->where(fn ($q) => $q->whereNull('eselon')->orWhereNotIn('eselon', [
                    Eselon::II_A->value,
                    Eselon::II_B->value,
                    Eselon::III_A->value,
                    Eselon::III_B->value,
                    Eselon::IV_A->value,
                    Eselon::IV_B->value,
                ]))
                ->with(['bidang:id,nama', 'jabatan:id,nama'])
                ->orderBy('name')
                ->get(['id', 'name', 'bidang_id', 'jabatan_id', 'jabatan_tim_kreatif'])
                ->map(function (User $u) use ($countsByUser): array {
                    $row = $countsByUser->get($u->id);
                    $total = (int) ($row->total_ikut ?? 0);
                    $timLabel = $u->jabatan_tim_kreatif?->getLabel() ?? $u->jabatan_tim_kreatif?->value;

                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'bidang' => $u->bidang?->nama ?? '-',
                        'tim_kreatif' => $timLabel ?: ($u->jabatan?->nama ?? 'Staf'),
                        'total' => $total,
                        'terakhir' => $row?->terakhir_ikut ? \Carbon\Carbon::parse($row->terakhir_ikut)->format('d/m/Y') : null,
                    ];
                })
                ->sortBy([
                    ['total', 'asc'],
                    ['name', 'asc'],
                ])
                ->values();

            $belumPernahCount = $semuaPegawai->where('total', 0)->count();
            $sudahIkutCount = $semuaPegawai->where('total', '>', 0)->count();

            $q = mb_strtolower(trim($this->searchPegawai));
            $rekapKeikutsertaan = $semuaPegawai
                ->when($this->filterIkut === 'belum', fn ($c) => $c->where('total', 0))
                ->when($this->filterIkut === 'sudah', fn ($c) => $c->where('total', '>', 0))
                ->when($q !== '', fn ($c) => $c->filter(
                    fn (array $item): bool => str_contains(mb_strtolower($item['name'] . ' ' . $item['bidang']), $q)
                ))
                ->values();
        }

        return view('livewire.mobile.surat-tugas.index', [
            'suratTugasList' => $suratTugasList,
            'countSemua' => $countSemua,
            'countTimKreatif' => $countTimKreatif,
            'countBiasa' => $countBiasa,
            'selectedSurat' => $selectedSurat,
            'canCreate' => $user->canManageSuratTugas(),
            'myTotalTerbit' => $myTotalTerbit,
            'myBulanIni' => $myBulanIni,
            'rekapKeikutsertaan' => $rekapKeikutsertaan,
            'belumPernahCount' => $belumPernahCount,
            'sudahIkutCount' => $sudahIkutCount,
        ]);
    }
}
