<?php

declare(strict_types=1);

namespace App\Livewire\Mobile\Concerns;

use App\Models\RiwayatGolongan;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPendidikan;
use App\Services\Mobile\ProfilService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

trait ManagesRiwayatProfil
{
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

    public function deleteGolongan(int $id, ProfilService $service): void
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

    public function deleteJabatan(int $id, ProfilService $service): void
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

    public function deletePendidikan(int $id, ProfilService $service): void
    {
        $service->deleteRiwayat(RiwayatPendidikan::class, (int) Auth::id(), $id);
        $this->dispatch('toast', message: 'Riwayat pendidikan berhasil dihapus.');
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
        } catch (ValidationException $e) {
            $this->{$field} = null;
            throw $e;
        }
    }
}
