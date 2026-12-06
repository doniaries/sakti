<?php

namespace App\Filament\Pages;

use App\Models\Bidang;
use App\Models\User;
use App\Services\AbsensiRekapService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class RekapAbsensiPegawai extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $navigationLabel = 'Rekap Harian & Bulanan';

    protected static ?string $title = 'Rekap Absensi Pegawai';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.rekap-absensi-pegawai';

    public string $mode = 'bulanan';

    public string $tanggal = '';

    public int $tahun;

    public int $bulan;

    public ?int $bidangId = null;

    public string $search = '';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && (
            $user->hasAnyRole(['super_admin', 'superadmin', 'admin', 'admin_kepegawaian', 'pimpinan', 'pa', 'pptk', 'ppk'])
            || $user->isKepalaBidang()
        );
    }

    public function mount(): void
    {
        $this->tanggal = now()->toDateString();
        $this->tahun = (int) now()->format('Y');
        $this->bulan = (int) now()->format('n');
    }

    public function getViewData(): array
    {
        $pegawaiQuery = User::query()
            ->bukanSuperAdmin()
            ->with(['bidang:id,nama', 'jabatan:id,nama'])
            ->where('aktif', true)
            ->when($this->bidangId, fn ($q) => $q->where('bidang_id', $this->bidangId))
            ->when(trim($this->search) !== '', fn ($q) => $q->where('name', 'like', '%' . trim($this->search) . '%'))
            ->orderBy('name');

        $pegawais = $pegawaiQuery->get(['id', 'name', 'nip', 'bidang_id', 'jabatan_id', 'avatar_url']);
        $bidangs = Bidang::query()->orderBy('nama')->get(['id', 'nama']);

        if ($this->mode === 'harian') {
            $rows = AbsensiRekapService::rekapHarian($pegawais, $this->tanggal ?: now()->toDateString());

            return [
                'rows' => $rows,
                'hariKerja' => 0,
                'bidangs' => $bidangs,
            ];
        }

        $rekap = AbsensiRekapService::rekapBulanan($pegawais, $this->tahun, $this->bulan);

        return [
            'rows' => $rekap['rows'],
            'hariKerja' => $rekap['hariKerja'],
            'bidangs' => $bidangs,
        ];
    }
}
