<?php

declare(strict_types=1);

namespace App\Livewire\Mobile\SuratTugas;

use App\Enums\Eselon;
use App\Models\SuratTugas;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.mobile')]
#[Title('Buat Surat Tugas - SAKTI Mobile')]
class Form extends Component
{
    use WithFileUploads;

    public ?int $suratTugasId = null;
    public ?string $existingBuktiPath = null;
    public string $jenis_surat_tugas = 'biasa';
    public string $jenis_dasar = 'lisan';
    public string $dasar_surat_undangan = '';
    public string $asal_surat_undangan = '';
    public string $perihal_surat_undangan = '';
    public string $tanggal_surat_undangan = '';
    public string $lokasi = '';
    public string $jam_acara = '';
    public string $tanggal_mulai = '';
    public string $tanggal_selesai = '';
    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $bukti_surat_undangan = null;
    /** @var array<int, int|string> */
    public array $penanggung_jawab_ids = [];

    public array $koordinator_ids = [];
    public ?int $penandatangan_id = null;
    /** @var array<int, int|string> */
    public array $pegawai_ids = [];
    public array $peran_tugas = [];

    public array $alat_digunakan = [];
    public string $keterangan = '';

    public function mount(?SuratTugas $suratTugas = null): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canManageSuratTugas(), 403);

        if ($suratTugas && $suratTugas->exists) {
            if ($suratTugas->status === 'terbit') {
                session()->flash('error', 'Surat Tugas yang sudah terbit tidak dapat diedit.');
                $this->redirectRoute('mobile.surat-tugas.index');
                return;
            }

            $this->suratTugasId = $suratTugas->id;
            $this->jenis_surat_tugas = str_contains(strtoupper((string) $suratTugas->nomor_surat), '/TK/') ? 'tim_kreatif' : 'biasa';
            $this->existingBuktiPath = $suratTugas->bukti_surat_undangan;
            $this->jenis_dasar = ($suratTugas->dasar_surat_undangan === 'Perintah Lisan Pimpinan' && blank($suratTugas->asal_surat_undangan))
                ? 'lisan'
                : 'ada_surat';
            $this->dasar_surat_undangan = (string) ($suratTugas->dasar_surat_undangan ?? '');
            $this->asal_surat_undangan = (string) ($suratTugas->asal_surat_undangan ?? '');
            $this->perihal_surat_undangan = (string) ($suratTugas->perihal_surat_undangan ?? $suratTugas->nama_kegiatan ?? '');
            $this->tanggal_surat_undangan = $suratTugas->tanggal_surat_undangan ? $suratTugas->tanggal_surat_undangan->toDateString() : '';
            $this->lokasi = (string) ($suratTugas->lokasi ?? '');
            $this->jam_acara = (string) ($suratTugas->jam_acara ?? '');
            $this->tanggal_mulai = $suratTugas->tanggal_mulai ? $suratTugas->tanggal_mulai->toDateString() : now()->addDay()->toDateString();
            $this->tanggal_selesai = $suratTugas->tanggal_selesai ? $suratTugas->tanggal_selesai->toDateString() : $this->tanggal_mulai;
            $this->penanggung_jawab_ids = array_map('intval', $suratTugas->penanggung_jawab_ids ?? []);
            $this->koordinator_ids = array_map('intval', $suratTugas->koordinator_ids ?? []);
            $this->penandatangan_id = $suratTugas->penandatangan_id ? (int) $suratTugas->penandatangan_id : null;
            $this->pegawai_ids = $suratTugas->pegawais()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
            $this->peran_tugas = $suratTugas->pegawais->pluck('pivot.peran_tugas', 'id')->map(fn ($v) => (string) ($v ?? ''))->all();
            $this->alat_digunakan = $suratTugas->pegawais->pluck('pivot.alat_digunakan', 'id')->map(fn ($v) => (string) ($v ?? ''))->all();
            $this->keterangan = (string) ($suratTugas->keterangan ?? '');
            return;
        }

        $tomorrow = now()->addDay()->toDateString();
        $this->tanggal_mulai = $tomorrow;
        $this->tanggal_selesai = $tomorrow;
        $this->keterangan = implode("\n", [
            '1. Personil yang ditunjuk wajib mempersiapkan perlengkapan liputan (HP pribadi atau peralatan kantor yang tersedia) sebelum kegiatan dimulai.',
            '2. Hadir tepat waktu di lokasi kegiatan sesuai jadwal yang telah ditetapkan.',
            '3. Segera unggah seluruh hasil dokumentasi ke Google Drive: https://drive.google.com/drive/folders/1yt9pvbf5QJUQDq8CfEmN_PgzZzVsAlQ- (Folder: Bank Data / CFD / Bulan berjalan).',
        ]);
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canManageSuratTugas(), 403);

        try {
            $validated = $this->validate([
                'dasar_surat_undangan' => ['nullable', 'string', 'max:500'],
                'asal_surat_undangan' => ['nullable', 'string', 'max:255'],
                'perihal_surat_undangan' => ['required', 'string', 'max:255'],
                'tanggal_surat_undangan' => ['nullable', 'date'],
                'lokasi' => ['required', 'string', 'max:255'],
                'jam_acara' => ['nullable', 'string', 'max:20'],
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                'bukti_surat_undangan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
                'penanggung_jawab_ids' => ['required', 'array', 'min:1'],
                'koordinator_ids' => ['nullable', 'array'],
                'penanggung_jawab_ids.*' => ['integer', 'exists:users,id'],
                'penandatangan_id' => ['nullable', 'integer', 'exists:users,id'],
                'pegawai_ids' => ['nullable', 'array'],
                'pegawai_ids.*' => ['integer', 'exists:users,id'],
                'keterangan' => ['nullable', 'string'],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->dispatch('sakti-validation-modal', errors: $e->validator->errors()->all());
            throw $e;
        }

        $buktiPath = ($this->jenis_dasar === 'ada_surat' && $this->bukti_surat_undangan)
            ? $this->bukti_surat_undangan->store('surat-tugas/undangan', 'public')
            : ($this->jenis_dasar === 'ada_surat' ? $this->existingBuktiPath : null);

        $payload = [
            'dasar_surat_undangan' => $this->jenis_dasar === 'lisan'
                ? (filled($validated['dasar_surat_undangan']) ? $validated['dasar_surat_undangan'] : 'Perintah Lisan Pimpinan')
                : ($validated['dasar_surat_undangan'] ?: null),
            'asal_surat_undangan' => $this->jenis_dasar === 'ada_surat' ? ($validated['asal_surat_undangan'] ?: null) : null,
            'perihal_surat_undangan' => $validated['perihal_surat_undangan'],
            'nama_kegiatan' => $validated['perihal_surat_undangan'],
            'tanggal_surat_undangan' => $this->jenis_dasar === 'ada_surat' ? ($validated['tanggal_surat_undangan'] ?: null) : null,
            'lokasi' => $validated['lokasi'],
            'jam_acara' => $validated['jam_acara'] ?: null,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'bukti_surat_undangan' => $buktiPath,
            'penanggung_jawab_ids' => array_map('intval', $validated['penanggung_jawab_ids']),
            'koordinator_ids' => array_map('intval', $validated['koordinator_ids'] ?? []),
            'penandatangan_id' => $validated['penandatangan_id'] ?: null,
            'keterangan' => $validated['keterangan'] ?: null,
        ];

        if ($this->suratTugasId) {
            $suratTugas = SuratTugas::findOrFail($this->suratTugasId);
            abort_if($suratTugas->status === 'terbit', 403);
            $wasTimKreatif = str_contains(strtoupper((string) $suratTugas->nomor_surat), '/TK/');
            $wantTimKreatif = $this->jenis_surat_tugas === 'tim_kreatif';
            if ($wasTimKreatif !== $wantTimKreatif) {
                $payload['nomor_surat'] = SuratTugas::generateNomorSurat(
                    \Illuminate\Support\Carbon::parse($validated['tanggal_mulai']),
                    $this->jenis_surat_tugas
                );
            }
            $suratTugas->update($payload);
            $syncData = [];
            foreach ($validated['pegawai_ids'] ?? [] as $uid) {
                $peran = trim((string) ($this->peran_tugas[$uid] ?? ''));
                $alat = trim((string) ($this->alat_digunakan[$uid] ?? ''));
                $syncData[(int) $uid] = [
                    'peran_tugas' => $peran !== '' ? $peran : null,
                    'alat_digunakan' => $alat !== '' ? $alat : null,
                ];
            }
            $suratTugas->pegawais()->sync($syncData);

            $penandatangan = $suratTugas->fresh()?->penandatangan;
            if ($penandatangan && (int) $penandatangan->id !== (int) $user->id && $suratTugas->status === 'diajukan') {
                $judulNotif = 'Perubahan Surat Tugas';
                $pesanNotif = "{$user->name} memperbarui Surat Tugas \"{$suratTugas->nama_kegiatan}\" yang menunggu tanda tangan Anda.";

                try {
                    Notification::make()
                        ->title($judulNotif)
                        ->body($pesanNotif)
                        ->warning()
                        ->sendToDatabase($penandatangan);
                } catch (\Throwable $e) {
                    report($e);
                }

                $penandatangan->sendWebPush(
                    $judulNotif,
                    $pesanNotif,
                    route('mobile.persetujuan', ['tab' => 'surat_tugas'])
                );
            }

            session()->flash('notify', [
                'type' => 'success',
                'title' => 'Surat Tugas Diperbarui',
                'message' => 'Perubahan Surat Tugas berhasil disimpan.',
            ]);
        } else {
            $suratTugas = SuratTugas::create($payload + [
                'nomor_surat' => SuratTugas::generateNomorSurat(
                    \Illuminate\Support\Carbon::parse($validated['tanggal_mulai']),
                    $this->jenis_surat_tugas
                ),
                'status' => 'draft',
                'sumber' => 'mobile_pwa',
                'created_by' => $user->id,
            ]);

            if (! empty($validated['pegawai_ids'])) {
                $syncData = [];
                foreach ($validated['pegawai_ids'] as $uid) {
                    $peran = trim((string) ($this->peran_tugas[$uid] ?? ''));
                    $syncData[(int) $uid] = ['peran_tugas' => $peran !== '' ? $peran : null];
                }
                $suratTugas->pegawais()->sync($syncData);
            }

            $penandatangan = $suratTugas->penandatangan;
            if ($penandatangan && (int) $penandatangan->id !== (int) $user->id) {
                $judulNotif = 'Persetujuan Surat Tugas';
                $pesanNotif = "{$user->name} mengajukan Surat Tugas \"{$suratTugas->nama_kegiatan}\" untuk ditandatangani.";

                try {
                    Notification::make()
                        ->title($judulNotif)
                        ->body($pesanNotif)
                        ->warning()
                        ->sendToDatabase($penandatangan);
                } catch (\Throwable $e) {
                    report($e);
                }

                $penandatangan->sendWebPush(
                    $judulNotif,
                    $pesanNotif,
                    route('mobile.persetujuan', ['tab' => 'surat_tugas'])
                );
            }

            session()->flash('notify', [
                'type' => 'success',
                'title' => 'Draft Surat Tugas Disimpan',
                'message' => 'Surat Tugas berhasil disimpan sebagai draft. Anda dapat mengedit atau mengirimnya dari daftar Surat Tugas.',
            ]);
        }

        $this->redirectRoute('mobile.surat-tugas.index');
    }

    public function removePersonil(int $id): void
    {
        $this->pegawai_ids = array_values(array_filter(
            $this->pegawai_ids,
            fn ($pid) => (int) $pid !== $id
        ));
        unset($this->peran_tugas[$id]);
        unset($this->alat_digunakan[$id]);
    }

    public function render(): View
    {
        $penanggungJawabs = User::query()
            ->bukanSuperAdmin()
            ->where('aktif', true)
            ->whereIn('eselon', [
                Eselon::II_A->value,
                Eselon::II_B->value,
                Eselon::III_A->value,
                Eselon::III_B->value,
                Eselon::IV_A->value,
                Eselon::IV_B->value,
            ])
            ->with('jabatan')
            ->orderBy('id')
            ->get(['id', 'name', 'jabatan_id', 'eselon']);

        $penandatangans = $penanggungJawabs->filter(fn (User $u) => in_array(
            $u->eselon instanceof Eselon ? $u->eselon->value : $u->eselon,
            [Eselon::III_A->value, Eselon::III_B->value],
            true
        ));

        $ikutCounts = \Illuminate\Support\Facades\DB::table('surat_tugas_user as stu')
            ->join('surat_tugas as st', 'st.id', '=', 'stu.surat_tugas_id')
            ->where('st.status', 'terbit')
            ->whereNull('st.deleted_at')
            ->whereYear('st.tanggal_mulai', now()->year)
            ->whereMonth('st.tanggal_mulai', now()->month)
            ->selectRaw('stu.user_id, COUNT(*) as total_ikut')
            ->groupBy('stu.user_id')
            ->pluck('total_ikut', 'stu.user_id');

        $timKreatif = User::query()
            ->bukanSuperAdmin()
            ->with('bidang:id,nama')
            ->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('eselon')->orWhereNotIn('eselon', [
                Eselon::II_A->value,
                Eselon::II_B->value,
                Eselon::III_A->value,
                Eselon::III_B->value,
                Eselon::IV_A->value,
                Eselon::IV_B->value,
            ]))
            ->orderBy('name')
            ->get(['id', 'name', 'jabatan_tim_kreatif', 'bidang_id'])
            ->each(function (User $u) use ($ikutCounts): void {
                $u->setAttribute('jumlah_ikut_acara', (int) ($ikutCounts[$u->id] ?? 0));
            })
            ->sortBy([
                ['jumlah_ikut_acara', 'asc'],
                ['name', 'asc'],
            ])
            ->values();

        $jamOptions = [
            '07:30', '08:00', '08:30', '09:00', '09:30',
            '10:00', '10:30', '11:00', '13:00', '13:30',
            '14:00', '14:30', '15:00', '16:00', '19:00', '20:00', '20:30', '21:00',
        ];

        $riwayatLokasi = SuratTugas::query()
            ->whereNotNull('lokasi')
            ->where('lokasi', '!=', '')
            ->latest('id')
            ->pluck('lokasi')
            ->unique()
            ->take(15)
            ->values();

        return view('livewire.mobile.surat-tugas.form', [
            'penanggungJawabs' => $penanggungJawabs,
            'penandatangans' => $penandatangans,
            'timKreatif' => $timKreatif,
            'jamOptions' => $jamOptions,
            'riwayatLokasi' => $riwayatLokasi,
        ]);
    }
}
