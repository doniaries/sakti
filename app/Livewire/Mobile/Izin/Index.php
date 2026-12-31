<?php

namespace App\Livewire\Mobile\Izin;

use App\Models\Bidang;
use App\Models\PengajuanIzin;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use App\Services\CutiWorkflowService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.mobile')]
#[Title('Pengajuan Izin & Cuti - Absensi LHK Mobile')]
class Index extends Component
{
    use WithPagination;
    public string $activeTab = 'saya'; // 'saya' atau 'verifikasi'
    public string $statusFilter = 'semua'; // 'semua', 'menunggu', 'disetujui', 'ditolak'
    public string $jenisFilter = '';
    public string $bidangFilter = '';
    public string $pegawaiFilter = '';
    public string $search = '';

    public function updatedBidangFilter(): void
    {
        $this->pegawaiFilter = '';
        $this->resetPage();
    }

    public ?PengajuanIzin $selectedPengajuan = null;
    public bool $showDetailModal = false;

    public string $catatanAksi = '';
    public ?int $targetAksiId = null;
    public string $tipeAksi = ''; // 'pertimbangan' | 'pybmc' | 'setujui' | 'tolak'
    public string $pilihanBkn = 'disetujui'; // 'disetujui' | 'perubahan' | 'ditangguhkan' | 'tidak_disetujui'
    public bool $showKonfirmasiModal = false;

    public ?int $batalTargetId = null;
    public string $alasanBatal = '';
    public bool $isDirectLeaderCancel = false;

    public function setTab(string $tab): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $this->activeTab = ($tab !== 'saya' && $user && $this->isPimpinanUser($user)) ? $tab : 'saya';
        $this->statusFilter = 'semua';
        $this->resetPage();
    }

    private function isPimpinanUser(User $user): bool
    {
        return $user->bawahan()->exists()
            || $this->canSeeAllBidang($user)
            || $user->hasAnyRole(['kabid', 'sekretaris'])
            || $user->isKepalaBidang()
            || CutiWorkflowService::isKabidMemilikiDelegasiPybmc($user);
    }

    private function canSeeAllBidang(User $user): bool
    {
        if ($user->hasAnyRole(['super_admin', 'pa', 'kepala_dinas'])
            || CutiWorkflowService::resolvePybmc()['user']?->id === $user->id) {
            return true;
        }

        if ($user->hasAnyRole(['kabid', 'sekretaris']) || $user->isKepalaBidang()) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'admin_kepegawaian']);
    }

    public function setFilter(string $status): void
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function bukaDetail(int $id): void
    {
        $this->selectedPengajuan = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'approver', 'atasanLangsung', 'pybmc'])->find($id);
        $this->showDetailModal = true;
    }

    public function tutupDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedPengajuan = null;
    }

    public function bukaModalAksi(int $id, string $tipe): void
    {
        $this->targetAksiId = $id;
        $this->tipeAksi = $tipe;
        $this->pilihanBkn = $tipe === 'tolak' ? 'tidak_disetujui' : 'disetujui';
        $this->catatanAksi = '';
        $this->showKonfirmasiModal = true;
    }

    public function tutupModalAksi(): void
    {
        $this->showKonfirmasiModal = false;
        $this->targetAksiId = null;
        $this->tipeAksi = '';
        $this->pilihanBkn = 'disetujui';
        $this->catatanAksi = '';
        $this->resetErrorBag();
    }

    public function submitAksi(int $id, string $tipe, string $pilihan = 'disetujui', string $catatan = ''): void
    {
        $this->targetAksiId = $id;
        $this->tipeAksi = $tipe;
        $this->pilihanBkn = $pilihan;
        $this->catatanAksi = $catatan;
        $this->resetErrorBag('catatanAksi');
        $this->eksekusiAksi();

        if (! $this->getErrorBag()->has('catatanAksi')) {
            $this->dispatch('izin-aksi-close');
        } else {
            $this->dispatch('izin-aksi-error', message: $this->getErrorBag()->first('catatanAksi'));
        }
    }

    public function eksekusiAksi(): void
    {
        if (! $this->targetAksiId || ! in_array($this->tipeAksi, ['pertimbangan', 'pybmc', 'setujui', 'tolak', 'kembalikan'], true)) {
            return;
        }

        /** @var User $currentUser */
        $currentUser = Auth::user();

        $pengajuan = PengajuanIzin::with(['jenisIzin', 'user'])->find($this->targetAksiId);
        if (! $pengajuan) {
            $this->tutupModalAksi();
            $this->tutupDetail();
            return;
        }

        try {
            if ($this->tipeAksi === 'kembalikan') {
                if (trim($this->catatanAksi) === '') {
                    $this->addError('catatanAksi', 'Pesan pengembalian ke pegawai wajib diisi.');
                    return;
                }

                CutiWorkflowService::kembalikanKePegawai($pengajuan, $currentUser, $this->catatanAksi);
                $this->tutupModalAksi();
                $this->tutupDetail();

                $this->dispatch('notify', [
                    'type' => 'warning',
                    'title' => 'Dikembalikan ke Pegawai',
                    'message' => "Pengajuan {$pengajuan->user?->name} dikembalikan ke pegawai untuk diperbaiki.",
                ]);
                return;
            }
            $pilihan = match ($this->tipeAksi) {
                'setujui' => 'disetujui',
                'tolak' => 'tidak_disetujui',
                default => $this->pilihanBkn,
            };

            $isPybmcStage = in_array($this->tipeAksi, ['pybmc', 'setujui'], true)
                || in_array($pengajuan->status, ['menunggu_keputusan_pybmc', 'menunggu_kadis'], true)
                || $currentUser->hasAnyRole(['pa', 'kepala_dinas']);

            if ($isPybmcStage) {
                CutiWorkflowService::berikanKeputusanPybmc($pengajuan, $currentUser, $pilihan, $this->catatanAksi);
                $judul = ($this->tipeAksi === 'tolak' || $pilihan === 'tidak_disetujui')
                    ? 'Pengajuan Ditolak'
                    : 'Persetujuan Disimpan';
            } else {
                CutiWorkflowService::berikanPertimbanganAtasan($pengajuan, $currentUser, $pilihan, $this->catatanAksi);
                $judul = ($this->tipeAksi === 'tolak' || $pilihan === 'tidak_disetujui')
                    ? 'Pengajuan Ditolak'
                    : 'Pertimbangan Disimpan';
            }

            $this->tutupModalAksi();
            $this->tutupDetail();

            $this->dispatch('notify', [
                'type' => 'success',
                'title' => $judul,
                'message' => "Pengajuan {$pengajuan->user?->name} berhasil diproses.",
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validasi gagal.';
            $this->addError('catatanAksi', $msg);
        }
    }

    public function batalkanPengajuan(int $id): void
    {
        $pengajuan = PengajuanIzin::where('user_id', Auth::id())->where('id', $id)->first();
        if (! $pengajuan) {
            return;
        }

        // Aturan Keras: Data yang sudah diproses atau disetujui TIDAK BISA DIHAPUS
        if (! in_array($pengajuan->status, ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan', 'dikembalikan'], true)) {
            $this->dispatch('notify', [
                'type' => 'error',
                'title' => 'Tidak Dapat Dihapus',
                'message' => 'Pengajuan yang sudah diproses atau disetujui tidak dapat dihapus kembali.',
            ]);
            return;
        }

        $user = $pengajuan->user;
        $jenisNama = $pengajuan->jenisIzin?->nama ?? 'Izin';
        $pengajuanId = $pengajuan->id;

        $pengajuan->delete();

        try {
            if ($user?->atasan) {
                \App\Services\PushNotificationService::sendFcmToUsers(
                    collect([$user->atasan]),
                    "Pengajuan Izin Dibatalkan: {$user->name}",
                    "Pegawai {$user->name} membatalkan pengajuan {$jenisNama}.",
                    ['type' => 'persetujuan', 'id' => (string) $pengajuanId, 'url' => '/mobile/persetujuan']
                );
            }
        } catch (\Throwable $e) {
            // Abaikan jika notifikasi gagal dikirim
        }

        $this->dispatch('notify', [
            'type' => 'success',
            'title' => 'Pengajuan Dibatalkan',
            'message' => 'Pengajuan izin telah berhasil dibatalkan dan dihapus.',
        ]);
    }

    public function bukaModalBatal(int $id, bool $directLeader = false): void
    {
        $this->batalTargetId = $id;
        $this->isDirectLeaderCancel = $directLeader;
        $this->alasanBatal = '';
        $this->resetErrorBag('alasanBatal');
    }

    public function tutupModalBatal(): void
    {
        $this->batalTargetId = null;
        $this->isDirectLeaderCancel = false;
        $this->alasanBatal = '';
        $this->resetErrorBag('alasanBatal');
    }

    public function submitPembatalanCuti(int $id, bool $directLeader, string $alasan): void
    {
        $this->batalTargetId = $id;
        $this->isDirectLeaderCancel = $directLeader;
        $this->alasanBatal = $alasan;
        $this->resetErrorBag('alasanBatal');
        $this->ajukanPembatalanCuti();

        if (! $this->getErrorBag()->has('alasanBatal')) {
            $this->dispatch('izin-batal-close');
        } else {
            $this->dispatch('izin-batal-error', message: $this->getErrorBag()->first('alasanBatal'));
        }
    }

    public function ajukanPembatalanCuti(): void
    {
        if (! $this->batalTargetId) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $pengajuan = PengajuanIzin::with(['jenisIzin', 'user'])->findOrFail($this->batalTargetId);

        try {
            if ($this->isDirectLeaderCancel) {
                CutiWorkflowService::batalkanOlehPimpinan($pengajuan, $user, $this->alasanBatal);
                $judul = 'Cuti Dibatalkan';
                $pesan = 'Cuti berhasil dibatalkan. Saldo cuti & jadwal absensi pegawai telah dipulihkan.';
            } else {
                CutiWorkflowService::ajukanPembatalan($pengajuan, $user, $this->alasanBatal);
                $judul = 'Cuti Dibatalkan';
                $pesan = 'Cuti Anda berhasil dibatalkan. Saldo cuti & jadwal absensi telah dipulihkan.';
            }

            $this->tutupModalBatal();
            $this->dispatch('notify', [
                'type' => 'success',
                'title' => $judul,
                'message' => $pesan,
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Validasi gagal.';
            $this->addError('alasanBatal', $msg);
        }
    }

    public function prosesPembatalan(int $id, bool $setujui): void
    {
        /** @var User $user */
        $user = Auth::user();
        $pengajuan = PengajuanIzin::with(['jenisIzin', 'user'])->findOrFail($id);

        try {
            CutiWorkflowService::prosesPembatalan($pengajuan, $user, $setujui);
            $this->tutupDetail();
            $this->dispatch('notify', [
                'type' => $setujui ? 'success' : 'warning',
                'title' => $setujui ? 'Pembatalan Disetujui' : 'Pembatalan Ditolak',
                'message' => $setujui
                    ? 'Pembatalan cuti disetujui. Saldo & jadwal absensi dipulihkan.'
                    : 'Permohonan pembatalan ditolak. Pengajuan tetap disetujui.',
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Tidak berwenang.';
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal', 'message' => $msg]);
        }
    }

    public function kembalikanKePegawai(int $id, ?string $catatan = null): void
    {
        /** @var User $user */
        $user = Auth::user();
        $pengajuan = PengajuanIzin::with(['jenisIzin', 'user'])->findOrFail($id);

        try {
            CutiWorkflowService::kembalikanKePegawai($pengajuan, $user, $catatan ?? $this->catatanAksi);
            $this->tutupDetail();
            $this->dispatch('notify', [
                'type' => 'warning',
                'title' => 'Dikembalikan ke Pegawai',
                'message' => "Pengajuan {$pengajuan->user?->name} dikembalikan ke pegawai untuk diperbaiki.",
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Tidak berwenang.';
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal', 'message' => $msg]);
        }
    }

    public function kembalikanKePertimbanganKabid(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();
        $pengajuan = PengajuanIzin::with(['jenisIzin', 'user'])->findOrFail($id);

        try {
            CutiWorkflowService::kembalikanKePertimbanganKabid($pengajuan, $user);
            $this->tutupDetail();
            $this->dispatch('notify', [
                'type' => 'success',
                'title' => 'Dikembalikan ke Pertimbangan Kabid',
                'message' => "Pengajuan {$pengajuan->user?->name} dikembalikan ke tahap pertimbangan Kabid/Atasan.",
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Tidak berwenang.';
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal', 'message' => $msg]);
        }
    }

    public function hapusOlehAdmin(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();
        $pengajuan = PengajuanIzin::with('user')->findOrFail($id);

        try {
            $nama = $pengajuan->user?->name ?? 'Pegawai';
            CutiWorkflowService::hapusOlehAdmin($pengajuan, $user);
            $this->tutupDetail();
            $this->dispatch('notify', [
                'type' => 'success',
                'title' => 'Pengajuan Dihapus',
                'message' => "Data pengajuan {$nama} berhasil dihapus dan absensi terkait dibersihkan.",
            ]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Tidak berwenang.';
            $this->dispatch('notify', ['type' => 'error', 'title' => 'Gagal', 'message' => $msg]);
        }
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();

        // Tentukan apakah user merupakan pimpinan / atasan / PyBMC
        $canSeeAllBidang = $this->canSeeAllBidang($user);
        $isKadisOrPybmcOnly = ($user->hasAnyRole(['pa', 'kepala_dinas']) || CutiWorkflowService::resolvePybmc()['user']?->id === $user->id)
            && ! $user->hasRole('super_admin');
        $isPimpinan = $this->isPimpinanUser($user);

        // Hitung pengajuan bawahan yang menunggu
        $bawahanIds = $user->bawahan()->pluck('id')->toArray();
        $kepalaBidangIds = Bidang::where('kepala_id', $user->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $managedBidangIds = ! empty($kepalaBidangIds)
            ? $kepalaBidangIds
            : ($user->bidang_id ? [(int) $user->bidang_id] : []);

        $scopeBidangAtauBawahan = function ($q) use ($managedBidangIds, $bawahanIds): void {
            $q->where(function ($sub) use ($managedBidangIds, $bawahanIds): void {
                if (! empty($bawahanIds)) {
                    $sub->whereIn('user_id', $bawahanIds);
                }
                if (! empty($managedBidangIds)) {
                    $sub->orWhereHas('user', fn ($uq) => $uq->whereIn('bidang_id', $managedBidangIds));
                }
                if (empty($bawahanIds) && empty($managedBidangIds)) {
                    $sub->whereRaw('1 = 0');
                }
            });
        };

        $queryMenungguBawahan = PengajuanIzin::whereIn('status', [
            'menunggu',
            'menunggu_pertimbangan_atasan',
            'menunggu_keputusan_pybmc',
            'menunggu_kadis',
            'menunggu_pembatalan',
        ]);

        if ($isKadisOrPybmcOnly) {
            $queryMenungguBawahan->where(function ($sub) use ($user): void {
                $sub->whereIn('status', ['menunggu_keputusan_pybmc', 'menunggu_kadis'])
                    ->orWhere(function ($direct) use ($user): void {
                        $direct->whereIn('status', ['diajukan', 'menunggu', 'menunggu_pertimbangan_atasan'])
                            ->where('atasan_langsung_id', $user->id);
                    });
            });
        } elseif (! $canSeeAllBidang) {
            $scopeBidangAtauBawahan($queryMenungguBawahan);
        }
        $countMenungguBawahan = $queryMenungguBawahan->count();

        $queryDaftarCount = PengajuanIzin::query()->where('status', '!=', 'draft');
        if (! $canSeeAllBidang) {
            $scopeBidangAtauBawahan($queryDaftarCount);
        }
        $countDaftar = $queryDaftarCount->count();

        // Query berdasarkan Tab Aktif
        if ($this->activeTab === 'verifikasi' && $isPimpinan) {
            $query = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'user.bidang.kepala', 'user.atasan', 'approver', 'atasanLangsung.bidang', 'pybmc'])
                ->whereIn('status', [
                    'diajukan',
                    'menunggu',
                    'menunggu_pertimbangan_atasan',
                    'menunggu_keputusan_pybmc',
                    'menunggu_kadis',
                    'menunggu_pembatalan',
                ])
                ->latest('created_at');

            if ($isKadisOrPybmcOnly) {
                $query->where(function ($sub) use ($user): void {
                    $sub->whereIn('status', ['menunggu_keputusan_pybmc', 'menunggu_kadis'])
                        ->orWhere('atasan_langsung_id', $user->id);
                });
            } elseif (! $canSeeAllBidang) {
                $scopeBidangAtauBawahan($query);
            }
        } elseif ($this->activeTab === 'semua_pegawai' && $isPimpinan) {
            $query = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'user.bidang.kepala', 'user.atasan', 'approver', 'atasanLangsung.bidang', 'pybmc'])
                ->where('status', '!=', 'draft')
                ->latest('id');

            if (! $canSeeAllBidang) {
                $scopeBidangAtauBawahan($query);
            }
        } else {
            $query = PengajuanIzin::with(['jenisIzin', 'user.jabatan', 'user.bidang.kepala', 'user.atasan', 'approver', 'atasanLangsung.bidang', 'pybmc'])
                ->where('user_id', $user->id)
                ->latest('id');
        }

        if (filled($this->jenisFilter)) {
            $query->where('jenis_izin_id', (int) $this->jenisFilter);
        }

        if (filled($this->bidangFilter)) {
            $query->whereHas('user', fn ($q) => $q->where('bidang_id', (int) $this->bidangFilter));
        }

        if (filled($this->pegawaiFilter)) {
            $query->where('user_id', (int) $this->pegawaiFilter);
        }

        if (filled(trim($this->search))) {
            $keyword = '%' . trim($this->search) . '%';
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', $keyword));
        }

        if ($this->statusFilter === 'menunggu') {
            $query->whereIn('status', [
                'diajukan',
                'menunggu',
                'menunggu_pertimbangan_atasan',
                'menunggu_keputusan_pybmc',
                'menunggu_kadis',
                'menunggu_pembatalan',
            ]);
        } elseif ($this->statusFilter === 'ditolak') {
            $query->whereIn('status', ['ditolak', 'tidak_disetujui']);
        } elseif ($this->statusFilter !== 'semua') {
            $query->where('status', $this->statusFilter);
        }

        $pengajuans = $query->simplePaginate(15);

        $cutiBentrokMap = [];
        if ($this->activeTab === 'verifikasi' && $isPimpinan) {
            $cutiItems = $pengajuans->getCollection()->filter(fn (PengajuanIzin $p): bool => $p->jenisIzin?->kategori === 'cuti' && $p->tanggal_mulai && $p->tanggal_selesai);
            if ($cutiItems->isNotEmpty()) {
                $minStart = $cutiItems->min('tanggal_mulai');
                $maxEnd = $cutiItems->max('tanggal_selesai');

                $allCutiPool = PengajuanIzin::query()
                    ->with(['user:id,name,bidang_id', 'user.bidang:id,nama'])
                    ->whereNotIn('status', ['ditolak', 'tidak_disetujui', 'dibatalkan', 'draft'])
                    ->whereHas('jenisIzin', fn ($q) => $q->where('kategori', 'cuti'))
                    ->whereDate('tanggal_mulai', '<=', $maxEnd)
                    ->whereDate('tanggal_selesai', '>=', $minStart)
                    ->orderBy('tanggal_mulai')
                    ->get(['id', 'user_id', 'tanggal_mulai', 'tanggal_selesai', 'status']);

                foreach ($cutiItems as $ci) {
                    $cStart = $ci->tanggal_mulai->toDateString();
                    $cEnd = $ci->tanggal_selesai->toDateString();
                    $bidangId = $ci->user?->bidang_id;

                    $cutiBentrokMap[$ci->id] = $allCutiPool
                        ->filter(function (PengajuanIzin $other) use ($ci, $cStart, $cEnd): bool {
                            if ((int) $other->user_id === (int) $ci->user_id) {
                                return false;
                            }
                            $oStart = $other->tanggal_mulai->toDateString();
                            $oEnd = $other->tanggal_selesai->toDateString();

                            return $oStart <= $cEnd && $oEnd >= $cStart;
                        })
                        ->sortByDesc(fn (PengajuanIzin $other): int => $bidangId && (int) $other->user?->bidang_id === (int) $bidangId ? 1 : 0)
                        ->values();
                }
            }
        }

        $aksiBentrokList = $this->targetAksiId
            ? ($cutiBentrokMap[$this->targetAksiId] ?? collect())
            : collect();

        $izinTabStatus = [
            'saya' => PengaturanAplikasi::isModuleEnabled('izin_tab_saya'),
            'verifikasi' => PengaturanAplikasi::isModuleEnabled('izin_tab_verifikasi'),
            'semua_pegawai' => PengaturanAplikasi::isModuleEnabled('izin_tab_daftar'),
        ];
        if (! ($izinTabStatus[$this->activeTab] ?? false)) {
            $firstEnabled = collect($izinTabStatus)->search(fn (bool $on): bool => $on);
            $this->activeTab = is_string($firstEnabled) ? $firstEnabled : 'saya';
        }

        $pengajuanTable = (new PengajuanIzin())->getTable();
        $jenisTable = (new \App\Models\JenisIzin())->getTable();
        $myCategoryCounts = PengajuanIzin::query()
            ->where("{$pengajuanTable}.user_id", $user->id)
            ->join($jenisTable, "{$jenisTable}.id", '=', "{$pengajuanTable}.jenis_izin_id")
            ->selectRaw("{$jenisTable}.kategori, COUNT(*) as total")
            ->groupBy("{$jenisTable}.kategori")
            ->pluck('total', 'kategori')
            ->all();

        $bidangOptions = Bidang::orderBy('nama')->get(['id', 'nama']);
        $pegawaiOptions = User::query()
            ->when(filled($this->bidangFilter), fn ($q) => $q->where('bidang_id', (int) $this->bidangFilter))
            ->orderBy('name')
            ->get(['id', 'name']);
        $jenisOptions = \App\Models\JenisIzin::orderBy('nama')->get(['id', 'nama']);
        $pybmcInfo = CutiWorkflowService::resolvePybmc();

        return view('livewire.mobile.izin.index', [
            'pengajuans' => $pengajuans,
            'isPimpinan' => $isPimpinan,
            'countMenungguBawahan' => $countMenungguBawahan,
            'countDaftar' => $countDaftar,
            'myCategoryCounts' => $myCategoryCounts,
            'bidangOptions' => $bidangOptions,
            'pegawaiOptions' => $pegawaiOptions,
            'jenisOptions' => $jenisOptions,
            'pybmcInfo' => $pybmcInfo,
            'cutiBentrokMap' => $cutiBentrokMap,
            'aksiBentrokList' => $aksiBentrokList,
            'izinTabStatus' => $izinTabStatus,
        ]);
    }
}
