<?php

namespace App\Livewire\Mobile\Disiplin;

use App\Models\DisiplinKonfigurasiAturan;
use App\Models\KasusDisiplin;
use App\Models\PengaturanAplikasi;
use App\Models\User;
use App\Services\DisiplinWorkflowService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('components.layouts.mobile', ['title' => 'Detail Pelanggaran Disiplin'])]
class Show extends Component
{
    use WithFileUploads;

    public KasusDisiplin $kasus;

    public string $keTahap = '';

    public string $catatan = '';

    public string $alasanKoreksi = '';

    public string $alasanBatal = '';

    public string $nomorSurat = '';

    public ?int $konfigurasiAturanId = null;

    public string $uraianTemuan = '';

    public string $kanalKontak = 'wa';

    public $buktiWa = null;

    public ?string $pesanSukses = null;

    public ?string $pesanError = null;

    public function mount(KasusDisiplin $kasus): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isSuperAdmin = $user && $user->hasAnyRole(['super_admin', 'superadmin']);
        abort_unless(PengaturanAplikasi::isModuleEnabled('pembinaan_disiplin') || $isSuperAdmin, 403, 'Modul BerAKHLAK & Pembinaan ASN sedang dinonaktifkan sementara oleh Administrator.');

        abort_unless($user && $user->can('view', $kasus), 403);

        $this->kasus = $kasus;
        $this->isiOtomatisDariSistem();
    }

    public function isiOtomatisDariSistem(): void
    {
        $data = app(DisiplinWorkflowService::class)->ringkasanDataOtomatis($this->kasus);
        $this->keTahap = (string) ($data['saran_tahap'] ?? '');
        $this->nomorSurat = (string) ($data['nomor_surat_otomatis'] ?? '');
        $this->konfigurasiAturanId = $data['saran_aturan_id'] ?? null;
        $this->catatan = (string) ($data['catatan_draft'] ?? '');
    }

    public function prosesTahap(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($aktor->can('processStage', $this->kasus), 403);

        $this->validate([
            'keTahap' => 'required|string',
            'catatan' => 'required|string|min:5',
        ]);

        try {
            $this->kasus = app(DisiplinWorkflowService::class)->transisiTahap($this->kasus, $this->keTahap, $aktor, [
                'catatan' => $this->catatan,
                'alasan_koreksi' => $this->alasanKoreksi ?: null,
                'nomor_surat' => $this->nomorSurat ?: null,
                'konfigurasi_aturan_id' => $this->konfigurasiAturanId,
            ]);
            $this->reset(['alasanKoreksi']);
            $this->isiOtomatisDariSistem();
            $this->pesanSukses = 'Tahap diproses. Dokumen PDF & notifikasi otomatis terkirim.';
        } catch (Throwable $e) {
            $this->pesanError = $e->getMessage();
        }
    }

    public function batalkanPelanggaran(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($aktor->can('processStage', $this->kasus), 403);

        $this->validate([
            'alasanBatal' => 'required|string|min:5|max:500',
        ], [
            'alasanBatal.required' => 'Alasan pembatalan wajib diisi.',
            'alasanBatal.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        try {
            $this->kasus = app(DisiplinWorkflowService::class)->batalkanPelanggaran($this->kasus, $aktor, $this->alasanBatal);
            $this->reset(['alasanBatal']);
            $this->pesanSukses = 'Pelanggaran berhasil dibatalkan beserta alasan tercatat.';
        } catch (Throwable $e) {
            $this->pesanError = $e->getMessage();
        }
    }

    public function tambahTemuan(): void
    {
        $this->reset(['pesanSukses', 'pesanError']);
        /** @var User $aktor */
        $aktor = Auth::user();
        abort_unless($aktor->can('viewInternalProteksi', $this->kasus), 403);

        $this->validate([
            'uraianTemuan' => 'required|string|min:5',
            'buktiWa' => 'nullable|file|max:5120',
        ]);

        $path = $this->buktiWa ? $this->buktiWa->store('disiplin/bukti', 'public') : null;
        app(DisiplinWorkflowService::class)->catatTemuan($this->kasus, $aktor, [
            'jenis_temuan' => 'kontak_pegawai',
            'kanal_kontak' => $this->kanalKontak,
            'uraian_fakta' => $this->uraianTemuan,
            'bukti_file' => $path,
        ]);

        $this->reset(['uraianTemuan', 'buktiWa']);
        $this->pesanSukses = 'Bukti temuan / kontak WA tersimpan permanen.';
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $this->kasus->loadMissing(['pegawai:id,name,nip,jabatan_id', 'pegawai.jabatan:id,nama', 'atasanLangsung:id,name', 'dokumens']);

        $bolehInternal = $user->can('viewInternalProteksi', $this->kasus);
        $bolehProses = $user->can('processStage', $this->kasus);
        $aturanList = ($bolehProses && ! in_array($this->kasus->status_alur, ['pemulihan', 'selesai_pembinaan'], true))
            ? DisiplinKonfigurasiAturan::query()
                ->where('status_kepegawaian', $this->kasus->jenis_asn)
                ->where('is_aktif', true)
                ->orderBy('urutan')
                ->get(['id', 'tingkat_hukuman', 'nama_hukuman'])
            : collect();

        $wf = app(DisiplinWorkflowService::class);
        $opsiTahapBerikutnya = $bolehProses ? $wf->opsiTahapBerikutnya($this->kasus) : [];
        $semuaTahap = $wf->daftarTahapDenganStatus($this->kasus);
        $ringkasanSistem = $wf->ringkasanDataOtomatis($this->kasus);

        return view('livewire.mobile.disiplin.show', compact('user', 'bolehInternal', 'bolehProses', 'aturanList', 'opsiTahapBerikutnya', 'semuaTahap', 'ringkasanSistem'));
    }
}
