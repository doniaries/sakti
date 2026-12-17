<?php

namespace App\Livewire\Mobile\Izin;

use App\Enums\JenisKelamin;
use App\Models\HariLibur;
use App\Models\JenisIzin;
use App\Models\PengajuanIzin;
use App\Services\CutiWorkflowService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.mobile')]
#[Title('Form Pengajuan Izin & Cuti - Absensi LHK Mobile')]
class Form extends Component
{
    use WithFileUploads;

    public $kategoriFilter = 'semua';
    public $jenis_izin_id = '';
    public ?string $tanggal_mulai = null;
    public ?string $tanggal_selesai = null;
    public array $selectedDates = [];
    public ?string $pickerDate = null;
    public $jumlah_hari = 1;
    public $alasan = '';
    public string $alamat_cuti = '';
    public string $telepon_cuti = '';
    public ?string $alasan_pengecualian_pppk = null;
    public ?int $kelahiran_anak_ke = 1;
    public bool $alasanMendesak = false;
    public string $alasanMendesakDetail = '';
    public mixed $lampiran = null;
    public ?int $editingId = null;
    public ?string $existingLampiran = null;

    public function mount()
    {
        $editId = request()->query('edit');
        if ($editId) {
            $pengajuan = PengajuanIzin::with('jenisIzin')
                ->where('user_id', Auth::id())
                ->whereIn('status', ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan'])
                ->find($editId);

            if ($pengajuan) {
                $this->editingId = $pengajuan->id;
                $this->kategoriFilter = $pengajuan->jenisIzin?->kategori ?? 'semua';
                $this->jenis_izin_id = (string) $pengajuan->jenis_izin_id;
                $this->tanggal_mulai = $pengajuan->tanggal_mulai?->format('Y-m-d');
                $this->tanggal_selesai = $pengajuan->tanggal_selesai?->format('Y-m-d');
                $this->jumlah_hari = $pengajuan->jumlah_hari;
                $this->alasan = $pengajuan->alasan;
                $this->alamat_cuti = (string) ($pengajuan->alamat_cuti ?? Auth::user()?->alamat ?? '');
                $this->telepon_cuti = (string) ($pengajuan->telepon_cuti ?? Auth::user()?->no_hp ?? '');
                $this->alasan_pengecualian_pppk = $pengajuan->alasan_pengecualian_pppk;
                $this->kelahiran_anak_ke = $pengajuan->kelahiran_anak_ke ?? 1;
                $this->existingLampiran = $pengajuan->lampiran;
                return;
            }
        }

        $this->alamat_cuti = (string) (Auth::user()?->alamat ?? '');
        $this->telepon_cuti = (string) (Auth::user()?->no_hp ?? '');

        $kategoriParam = request()->query('kategori');
        if ($kategoriParam && in_array($kategoriParam, ['izin', 'sakit', 'cuti'])) {
            $this->kategoriFilter = $kategoriParam;
        }

        $this->tanggal_mulai = now()->addDay()->format('Y-m-d');
        $this->tanggal_selesai = now()->addDay()->format('Y-m-d');

        $this->autoSelectJenisIzin();
        $this->hitungJumlahHari();
    }

    public function setKategori(string $kategori): void
    {
        $this->kategoriFilter = $kategori;
        $this->autoSelectJenisIzin();
    }

    protected function autoSelectJenisIzin()
    {
        $user = Auth::user();
        $allowed = CutiWorkflowService::allowedJenisIzinsForUser($user);
        if ($this->kategoriFilter !== 'semua') {
            $allowed = $allowed->where('kategori', $this->kategoriFilter)->values();
        }

        $first = $allowed->first(fn ($j) => $j->kode === 'cuti_tahunan' || str_contains(strtolower((string) $j->nama), 'cuti tahunan'))
            ?? $allowed->first();
        $this->jenis_izin_id = $first ? (string) $first->id : '';
    }

    public function updatedTanggalMulai()
    {
        $today = now()->format('Y-m-d');
        if ($this->tanggal_mulai && $this->tanggal_mulai < $today) {
            $this->tanggal_mulai = $today;
        }
        if ($this->tanggal_selesai && $this->tanggal_mulai > $this->tanggal_selesai) {
            $this->tanggal_selesai = $this->tanggal_mulai;
        }
        $this->hitungJumlahHari();
    }

    public function updatedTanggalSelesai()
    {
        $today = now()->format('Y-m-d');
        if ($this->tanggal_selesai && $this->tanggal_selesai < $today) {
            $this->tanggal_selesai = $today;
        }
        if ($this->tanggal_mulai && $this->tanggal_selesai < $this->tanggal_mulai) {
            $this->tanggal_selesai = $this->tanggal_mulai;
        }
        $this->hitungJumlahHari();
    }

    public function hitungJumlahHari()
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            $this->jumlah_hari = 1;
            return;
        }

        try {
            $start = Carbon::parse($this->tanggal_mulai);
            $end = Carbon::parse($this->tanggal_selesai);

            $count = 0;
            $period = CarbonPeriod::create($start, $end);
            foreach ($period as $date) {
                if (! HariLibur::isHariLibur($date)) {
                    $count++;
                }
            }
            $this->jumlah_hari = max(1, $count);
        } catch (\Exception $e) {
            $this->jumlah_hari = 1;
        }
    }

    public function updatedPickerDate(?string $value): void
    {
        $this->resetErrorBag('pickerDate');
        if (! $value) {
            return;
        }
        $minDate = now()->addDay()->format('Y-m-d');
        if ($value < $minDate) {
            $value = $minDate;
        }

        $infoLibur = HariLibur::getInfoHariLibur($value);
        if ($infoLibur['is_libur'] ?? false) {
            $this->pickerDate = null;
            $this->addError('pickerDate', 'Tanggal ' . Carbon::parse($value)->format('d/m/Y') . ' adalah ' . ($infoLibur['label'] ?? 'Hari Libur') . ' dan tidak memotong kuota cuti.');

            return;
        }

        if (! in_array($value, $this->selectedDates, true)) {
            $this->selectedDates[] = $value;
            sort($this->selectedDates);
        }
        $this->pickerDate = null;
        $this->jumlah_hari = count($this->selectedDates) ?: 1;
        if (! empty($this->selectedDates)) {
            $this->tanggal_mulai = $this->selectedDates[0];
            $this->tanggal_selesai = end($this->selectedDates);
        }
    }

    public function removeSelectedDate(string $date): void
    {
        $this->selectedDates = array_values(array_filter(
            $this->selectedDates,
            fn (string $d) => $d !== $date
        ));
        $this->jumlah_hari = count($this->selectedDates) ?: 1;
        if (! empty($this->selectedDates)) {
            $this->tanggal_mulai = $this->selectedDates[0];
            $this->tanggal_selesai = end($this->selectedDates);
        }
    }

    public function save()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $selectedJenis = JenisIzin::find($this->jenis_izin_id);
        $wajibLampiran = ($selectedJenis?->kategori === 'sakit' && ($selectedJenis?->butuh_lampiran ?? false));

        // Validasi pembatasan kuota cuti pegawai sesuai jenis cuti yang dipilih
        if ($selectedJenis?->kategori === 'cuti' && $selectedJenis->kuota_hari) {
            $kuotaInfo = $this->hitungKuotaJenis($user, $selectedJenis);
            $sisaCuti = $kuotaInfo['sisa'];
            if ($this->jumlah_hari > $sisaCuti) {
                $this->addError('jumlah_hari', "Jumlah hari cuti ({$this->jumlah_hari} hari) melebihi sisa kuota {$selectedJenis->nama} Anda ({$sisaCuti} hari).");
                return;
            }
        }

        $rules = [
            'jenis_izin_id' => 'required|exists:jenis_izins,id',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|min:5|max:500',
            'alamat_cuti' => $selectedJenis?->kategori === 'cuti' ? 'required|string|max:255' : 'nullable|string|max:255',
            'telepon_cuti' => $selectedJenis?->kategori === 'cuti' ? 'required|string|max:30' : 'nullable|string|max:30',
        ];

        // Lampiran hanya diwajibkan untuk Sakit dengan Surat Dokter (kecuali sudah ada lampiran saat edit)
        if ($wajibLampiran && ! $this->existingLampiran) {
            $rules['lampiran'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:2048';
        } else {
            $rules['lampiran'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048';
        }

        $this->validate($rules, [
            'jenis_izin_id.required' => 'Pilih jenis izin/cuti terlebih dahulu.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tanggal_mulai.after' => 'Tanggal mulai minimal besok (tidak boleh hari ini atau hari kemarin).',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.required' => 'Alasan / keterangan permohonan wajib diisi.',
            'lampiran.required' => 'Wajib mengunggah Surat Keterangan Sakit dari Dokter.',
            'lampiran.max' => 'Ukuran berkas lampiran maksimal 2MB.',
        ]);

        if (empty($this->selectedDates) && $this->tanggal_mulai && $this->tanggal_selesai) {
            $hariKerja = 0;
            foreach (CarbonPeriod::create(Carbon::parse($this->tanggal_mulai), Carbon::parse($this->tanggal_selesai)) as $dt) {
                if (! HariLibur::isHariLibur($dt)) {
                    $hariKerja++;
                }
            }
            if ($hariKerja === 0) {
                $this->addError('tanggal_mulai', 'Seluruh tanggal yang dipilih jatuh pada akhir pekan, hari libur, atau cuti bersama.');

                return;
            }
            $this->jumlah_hari = $hariKerja;
        }

        if ($selectedJenis?->kategori === 'cuti') {
            $kuotaBidang = CutiWorkflowService::cekKuotaCutiBersamaanBidang($user, $selectedJenis, $this->getSelectedDatesForCheck(), $this->editingId);
            if ($kuotaBidang['penuh'] ?? false) {
                if (! $this->alasanMendesak) {
                    $this->addError('alasanMendesakDetail', 'Kuota cuti bidang pada tanggal tersebut penuh. Centang opsi Alasan Mendesak/Penting atau pilih tanggal lain.');
                    return;
                }
                if (mb_strlen(trim($this->alasanMendesakDetail)) < 10) {
                    $this->addError('alasanMendesakDetail', 'Jelaskan alasan mendesak/penting minimal 10 karakter.');
                    return;
                }
            }
        }

        if ($selectedJenis) {
            CutiWorkflowService::validasiPengajuan($user, $selectedJenis, [
                'jumlah_hari' => $this->jumlah_hari,
                'lampiran' => $this->lampiran,
                'existingLampiran' => $this->existingLampiran,
                'alasan_pengecualian_pppk' => $this->alasan_pengecualian_pppk,
                'kelahiran_anak_ke' => $this->kelahiran_anak_ke,
            ]);
        }

        $sudahAda = PengajuanIzin::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['menunggu', 'menunggu_pertimbangan_atasan', 'menunggu_keputusan_pybmc', 'menunggu_kadis'])
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->whereDate('tanggal_mulai', '<=', $this->tanggal_selesai)
            ->whereDate('tanggal_selesai', '>=', $this->tanggal_mulai)
            ->exists();

        if ($sudahAda) {
            $this->addError('tanggal_mulai', 'Anda sudah memiliki pengajuan izin yang masih menunggu persetujuan pada rentang tanggal tersebut. Batalkan atau edit pengajuan sebelumnya terlebih dahulu.');
            return;
        }

        $pathLampiran = $this->existingLampiran;
        if ($wajibLampiran && $this->lampiran) {
            $pathLampiran = $this->lampiran->store('lampiran-izin', 'public');
        } elseif ($this->lampiran && $selectedJenis?->kategori !== 'izin') {
            $pathLampiran = $this->lampiran->store('lampiran-izin', 'public');
        }

        $atasanLangsung = CutiWorkflowService::resolveAtasanLangsung($user);
        $pybmcInfo = CutiWorkflowService::resolvePybmc();

        $isUpdate = false;
        if ($this->editingId) {
            $pengajuan = PengajuanIzin::where('user_id', $user->id)
                ->whereIn('status', ['draft', 'diajukan', 'menunggu', 'menunggu_pertimbangan_atasan', 'dikembalikan'])
                ->findOrFail($this->editingId);

            $pengajuan->update([
                'jenis_izin_id' => $this->jenis_izin_id,
                'tanggal_mulai' => $this->tanggal_mulai,
                'tanggal_selesai' => $this->tanggal_selesai,
                'jumlah_hari' => $this->jumlah_hari,
                'alasan' => $this->alasan,
                'alamat_cuti' => $this->alamat_cuti ?: null,
                'telepon_cuti' => $this->telepon_cuti ?: null,
                'alasan_pengecualian_pppk' => $this->alasan_pengecualian_pppk ?: null,
                'kelahiran_anak_ke' => $this->kelahiran_anak_ke ?: null,
                'lampiran' => $pathLampiran,
                'atasan_langsung_id' => $atasanLangsung?->id,
                'pybmc_id' => $pybmcInfo['user']?->id,
                'status' => 'menunggu_pertimbangan_atasan',
            ]);
            $isUpdate = true;
        } else {
            $datesToCreate = ! empty($this->selectedDates) ? $this->selectedDates : null;
            if ($datesToCreate) {
                foreach ($datesToCreate as $tgl) {
                    $pengajuan = PengajuanIzin::create([
                        'user_id' => $user->id,
                        'jenis_izin_id' => $this->jenis_izin_id,
                        'tanggal_mulai' => $tgl,
                        'tanggal_selesai' => $tgl,
                        'jumlah_hari' => 1,
                        'alasan' => $this->alasan,
                        'alamat_cuti' => $this->alamat_cuti ?: null,
                        'telepon_cuti' => $this->telepon_cuti ?: null,
                        'alasan_pengecualian_pppk' => $this->alasan_pengecualian_pppk ?: null,
                        'kelahiran_anak_ke' => $this->kelahiran_anak_ke ?: null,
                        'lampiran' => $pathLampiran,
                        'status' => 'menunggu_pertimbangan_atasan',
                        'atasan_langsung_id' => $atasanLangsung?->id,
                        'pybmc_id' => $pybmcInfo['user']?->id,
                        'saldo_dikurangi' => false,
                    ]);
                }
            } else {
                $pengajuan = PengajuanIzin::create([
                    'user_id' => $user->id,
                    'jenis_izin_id' => $this->jenis_izin_id,
                    'tanggal_mulai' => $this->tanggal_mulai,
                    'tanggal_selesai' => $this->tanggal_selesai,
                    'jumlah_hari' => $this->jumlah_hari,
                    'alasan' => $this->alasan,
                    'alamat_cuti' => $this->alamat_cuti ?: null,
                    'telepon_cuti' => $this->telepon_cuti ?: null,
                    'alasan_pengecualian_pppk' => $this->alasan_pengecualian_pppk ?: null,
                    'kelahiran_anak_ke' => $this->kelahiran_anak_ke ?: null,
                    'lampiran' => $pathLampiran,
                    'status' => 'menunggu_pertimbangan_atasan',
                    'atasan_langsung_id' => $atasanLangsung?->id,
                    'pybmc_id' => $pybmcInfo['user']?->id,
                    'saldo_dikurangi' => false,
                ]);
            }
        }

        // Kirim Push Notification ke Atasan Langsung yang dituju
        try {
            $recipients = collect();
            if ($user->atasan) {
                $recipients->push($user->atasan);
            }

            if ($recipients->isNotEmpty()) {
                $notifTitle = $isUpdate
                    ? "Pembaruan Pengajuan Izin: {$user->name}"
                    : "Pengajuan Izin Baru: {$user->name}";
                $notifBody = $isUpdate
                    ? "Pegawai {$user->name} memperbarui pengajuan {$selectedJenis?->nama} ({$this->jumlah_hari} hari: {$this->tanggal_mulai} s.d {$this->tanggal_selesai})."
                    : "Pegawai {$user->name} mengajukan {$selectedJenis?->nama} ({$this->jumlah_hari} hari: {$this->tanggal_mulai} s.d {$this->tanggal_selesai}).";

                \App\Services\PushNotificationService::sendFcmToUsers(
                    $recipients,
                    $notifTitle,
                    $notifBody,
                    ['type' => 'persetujuan', 'id' => (string) $pengajuan->id, 'url' => '/mobile/persetujuan']
                );
            }
        } catch (\Throwable $e) {
            // Silently continue if notification fails
        }

        session()->flash('success', $isUpdate
            ? 'Pengajuan izin berhasil diperbarui.'
            : 'Permohonan berhasil dikirim dan menunggu pertimbangan atasan.');

        return redirect()->route('mobile.izin.index');
    }

    /**
     * @return array<int, string>
     */
    private function getSelectedDatesForCheck(): array
    {
        if (! empty($this->selectedDates)) {
            return $this->selectedDates;
        }

        if (! $this->tanggal_mulai) {
            return [];
        }

        $start = Carbon::parse($this->tanggal_mulai);
        $end = $this->tanggal_selesai ? Carbon::parse($this->tanggal_selesai) : $start->copy();
        if ($end->lt($start)) {
            $end = $start->copy();
        }

        $dates = [];
        foreach (CarbonPeriod::create($start, $end) as $d) {
            $dates[] = $d->toDateString();
        }

        return $dates;
    }

    protected function hitungKuotaJenis(?\App\Models\User $user, ?JenisIzin $jenis): array
    {
        if (! $jenis || ! $jenis->kuota_hari) {
            return [
                'total' => (int) ($user->total_kuota_cuti ?? 12),
                'terpakai' => (int) ($user->cuti_terpakai ?? 0),
                'sisa' => (int) ($user->sisa_cuti ?? 12),
            ];
        }

        $tahun = now()->year;
        $isCutiTahunan = ($jenis->kode === 'cuti_tahunan') || str_contains(strtolower((string) $jenis->nama), 'cuti tahunan');
        $total = $isCutiTahunan
            ? (int) ($user?->total_kuota_cuti ?? $jenis->kuota_hari ?? 12)
            : (int) $jenis->kuota_hari;
        $terpakai = 0;

        $riwayat = PengajuanIzin::query()
            ->where('user_id', $user->id)
            ->where('jenis_izin_id', $jenis->id)
            ->where('status', 'disetujui')
            ->whereYear('tanggal_mulai', $tahun)
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        foreach ($riwayat as $item) {
            $period = CarbonPeriod::create(
                Carbon::parse($item->tanggal_mulai),
                Carbon::parse($item->tanggal_selesai)
            );
            foreach ($period as $date) {
                if ($date->year === $tahun && ! HariLibur::isHariLibur($date)) {
                    $terpakai++;
                }
            }
        }

        return [
            'total' => $total,
            'terpakai' => $terpakai,
            'sisa' => max(0, $total - $terpakai),
        ];
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $jenisIzins = CutiWorkflowService::allowedJenisIzinsForUser($user);
        if ($this->kategoriFilter !== 'semua') {
            $jenisIzins = $jenisIzins->where('kategori', $this->kategoriFilter)->values();
        }
        $selectedJenis = JenisIzin::find($this->jenis_izin_id);
        $kuotaInfo = $this->hitungKuotaJenis($user, $selectedJenis);
        $saldoBkn = CutiWorkflowService::hitungSaldoCuti($user);
        $atasanLangsung = CutiWorkflowService::resolveAtasanLangsung($user);
        $pybmcInfo = CutiWorkflowService::resolvePybmc();

        $riwayatPengajuan = PengajuanIzin::query()
            ->with('jenisIzin')
            ->where('user_id', $user->id)
            ->when($this->kategoriFilter !== 'semua', function ($q): void {
                $q->whereHas('jenisIzin', fn ($jq) => $jq->where('kategori', $this->kategoriFilter));
            })
            ->latest()
            ->limit(15)
            ->get();

        $cutiBersamaan = collect();
        if (($this->kategoriFilter === 'cuti' || $selectedJenis?->kategori === 'cuti') && ($this->tanggal_mulai || ! empty($this->selectedDates))) {
            $datesToCheck = ! empty($this->selectedDates) ? $this->selectedDates : null;
            $rangeStart = $this->tanggal_mulai ?: now()->addDay()->format('Y-m-d');
            $rangeEnd = $this->tanggal_selesai ?: $rangeStart;

            $cutiBersamaan = PengajuanIzin::query()
                ->with(['user:id,name,bidang_id', 'user.bidang:id,nama'])
                ->where('user_id', '!=', $user->id)
                ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
                ->whereNotIn('status', ['ditolak', 'tidak_disetujui', 'dibatalkan', 'draft'])
                ->whereHas('jenisIzin', fn ($q) => $q->where('kategori', 'cuti'))
                ->when($datesToCheck, function ($q) use ($datesToCheck): void {
                    $q->where(function ($sub) use ($datesToCheck): void {
                        foreach ($datesToCheck as $tgl) {
                            $sub->orWhere(function ($d) use ($tgl): void {
                                $d->whereDate('tanggal_mulai', '<=', $tgl)
                                    ->whereDate('tanggal_selesai', '>=', $tgl);
                            });
                        }
                    });
                }, function ($q) use ($rangeStart, $rangeEnd): void {
                    $q->whereDate('tanggal_mulai', '<=', $rangeEnd)
                        ->whereDate('tanggal_selesai', '>=', $rangeStart);
                })
                ->orderBy('tanggal_mulai')
                ->get();
        }

        $jumlahPegawaiCutiBersamaan = $cutiBersamaan->pluck('user_id')->unique()->count();
        $kuotaBidangStatus = ($this->kategoriFilter === 'cuti' || $selectedJenis?->kategori === 'cuti')
            ? CutiWorkflowService::cekKuotaCutiBersamaanBidang($user, $selectedJenis, $this->getSelectedDatesForCheck(), $this->editingId)
            : ['penuh' => false, 'max' => 0, 'total_bidang' => 0, 'tanggal_penuh' => null, 'jumlah_pada_tanggal' => 0, 'bidang_nama' => ''];
        $cutiAktifBelumSelesai = ($this->kategoriFilter === 'cuti' || $selectedJenis?->kategori === 'cuti')
            ? CutiWorkflowService::getCutiAktifBelumSelesai($user, $this->editingId)
            : null;

        return view('livewire.mobile.izin.form', [
            'user' => $user,
            'jenisIzins' => $jenisIzins,
            'selectedJenis' => $selectedJenis,
            'totalKuotaCuti' => $kuotaInfo['total'],
            'cutiTerpakai' => $kuotaInfo['terpakai'],
            'sisaCuti' => $kuotaInfo['sisa'],
            'riwayatPengajuan' => $riwayatPengajuan,
            'isPppk' => CutiWorkflowService::isPppk($user),
            'saldoBkn' => $saldoBkn,
            'atasanLangsung' => $atasanLangsung,
            'pybmcInfo' => $pybmcInfo,
            'cutiBersamaan' => $cutiBersamaan,
            'jumlahPegawaiCutiBersamaan' => $jumlahPegawaiCutiBersamaan,
            'kuotaBidangStatus' => $kuotaBidangStatus,
            'cutiAktifBelumSelesai' => $cutiAktifBelumSelesai,
        ]);
    }
}
