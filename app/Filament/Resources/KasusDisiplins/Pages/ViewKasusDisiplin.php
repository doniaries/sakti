<?php

namespace App\Filament\Resources\KasusDisiplins\Pages;

use App\Filament\Resources\KasusDisiplins\KasusDisiplinResource;
use App\Models\DisiplinKonfigurasiAturan;
use App\Models\KasusDisiplin;
use App\Models\KasusDisiplinDokumen;
use App\Models\User;
use App\Services\DisiplinNotifikasiService;
use App\Services\DisiplinPdfService;
use App\Services\DisiplinWorkflowService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ViewKasusDisiplin extends ViewRecord
{
    protected static string $resource = KasusDisiplinResource::class;

    public function infolist(Schema $schema): Schema
    {
        /** @var User|null $user */
        $user = Auth::user();
        /** @var KasusDisiplin $kasus */
        $kasus = $this->record;
        $bolehInternal = $user?->can('viewInternalProteksi', $kasus) ?? false;

        $sections = [
            Section::make('Ringkasan Kasus & Dasar Hukum')
                ->columns(3)
                ->schema([
                    TextEntry::make('nomor_register')->label('Nomor Register'),
                    TextEntry::make('pegawai.name')->label('Pegawai'),
                    TextEntry::make('jenis_asn')->label('Status ASN')->badge(),
                    TextEntry::make('status_label')->label('Tahap Saat Ini')->badge()->color('info'),
                    TextEntry::make('tanggal_dugaan_diketahui')->label('Dugaan Diketahui')->date('d/m/Y'),
                    TextEntry::make('deadline_perbup_30_hari_at')->label('Pengingat 30 Hari (Lokal)')->date('d/m/Y')->color('warning'),
                    TextEntry::make('dasar_hukum_kasus')->label('Dasar Hukum')->columnSpanFull(),
                    TextEntry::make('status_aturan_lokal')->label('Status Aturan Lokal')->columnSpanFull(),
                    TextEntry::make('uraian_dugaan')->label('Uraian Dugaan')->columnSpanFull(),
                ]),
            Section::make('Dokumen & Berita Acara Otomatis')
                ->schema([
                    RepeatableEntry::make('dokumens')
                        ->label('')
                        ->columns(4)
                        ->schema([
                            TextEntry::make('jenis_dokumen')->label('Dokumen')->badge(),
                            TextEntry::make('nomor_surat')->label('Nomor'),
                            TextEntry::make('tanggal_surat')->label('Tanggal')->date('d/m/Y'),
                            TextEntry::make('file_pdf')
                                ->label('Berkas PDF')
                                ->formatStateUsing(fn (?string $state) => $state ? 'Unduh PDF' : 'Belum tersedia')
                                ->url(fn (?string $state) => $state ? asset('storage/' . $state) : null, shouldOpenInNewTab: true),
                        ]),
                ]),
        ];

        if ($bolehInternal) {
            $sections[] = Section::make('Catatan Temuan & Upaya Menghubungi (Proteksi Atasan)')
                ->schema([
                    RepeatableEntry::make('temuans')
                        ->label('')
                        ->columns(4)
                        ->schema([
                            TextEntry::make('tanggal_kejadian')->label('Tanggal')->date('d/m/Y'),
                            TextEntry::make('jenis_temuan')->label('Jenis')->badge(),
                            TextEntry::make('kanal_kontak')->label('Kanal'),
                            TextEntry::make('uraian_fakta')->label('Fakta / Bukti'),
                        ]),
                ]);
        }

        return $schema->components($sections);
    }

    protected function getHeaderActions(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        /** @var KasusDisiplin $kasus */
        $kasus = $this->record;

        $canProcess = $user?->can('processStage', $kasus) ?? false;
        $canInternal = $user?->can('viewInternalProteksi', $kasus) ?? false;

        return [
            Action::make('proses_tahap')
                ->label('Proses Tahap Berikutnya')
                ->color('primary')
                ->visible($canProcess && ! in_array($kasus->status_alur, ['pemulihan', 'selesai_pembinaan'], true))
                ->form(function () use ($kasus): array {
                    $opsiNext = match ($kasus->status_alur) {
                        'deteksi' => ['klarifikasi' => '2. Klarifikasi (3 Hari Kerja)'],
                        'klarifikasi' => [
                            'pembinaan_lisan' => '3. Pembinaan Lisan (BA Pembinaan PDF)',
                            'panggilan_pemeriksaan' => '5. Panggilan Pemeriksaan Formal',
                            'selesai_pembinaan' => 'Tutup (Klarifikasi Wajar)',
                        ],
                        'pembinaan_lisan' => [
                            'teguran_tertulis_atasan' => '4. Teguran Tertulis Atasan + Kesanggupan',
                            'panggilan_pemeriksaan' => '5. Panggilan Pemeriksaan Formal',
                            'selesai_pembinaan' => 'Tutup (Membaik)',
                        ],
                        'teguran_tertulis_atasan' => [
                            'panggilan_pemeriksaan' => '5. Panggilan Pemeriksaan Formal',
                            'selesai_pembinaan' => 'Tutup (Membaik)',
                        ],
                        'panggilan_pemeriksaan' => ['pemeriksaan_bap' => '6. Pemeriksaan & BAP (Lampiran Angka 11)'],
                        'pemeriksaan_bap' => $kasus->butuhLhp()
                            ? ['lhp' => '7. Laporan Hasil Pemeriksaan (LHP)']
                            : ['keputusan_hukuman' => '8. Keputusan Hukuman Disiplin (Tanpa LHP)'],
                        'lhp' => ['keputusan_hukuman' => '8. Keputusan Hukuman Disiplin'],
                        'keputusan_hukuman' => ['penyampaian_keputusan' => '9. Penyampaian Keputusan'],
                        'penyampaian_keputusan' => [
                            'upaya_administratif' => '10. Upaya Administratif (Keberatan/Banding)',
                            'pemulihan' => '11. Pemulihan & Penutupan',
                        ],
                        'upaya_administratif' => ['pemulihan' => '11. Pemulihan & Penutupan'],
                        default => [],
                    };

                    return [
                        Select::make('ke_tahap')->label('Tahap Berikutnya')->options($opsiNext)->required(),
                        TextInput::make('nomor_surat')
                            ->label('Nomor Surat / BA / SK')
                            ->placeholder('Otomatis per bidang jika dikosongkan'),
                        DatePicker::make('tanggal_surat')->label('Tanggal Surat')->displayFormat('d/m/Y')->default(now()),
                        DatePicker::make('tanggal_panggilan_1')->label('Tanggal Panggilan (Khusus Tahap Panggilan)')->displayFormat('d/m/Y'),
                        DatePicker::make('tanggal_pemeriksaan_1')->label('Tanggal Pemeriksaan (Min +7 Hari Kerja)')->displayFormat('d/m/Y'),
                        Select::make('konfigurasi_aturan_id')
                            ->label('Jenis Hukuman (Khusus Tahap Keputusan — Sesuai Status ASN)')
                            ->options(fn (): array => DisiplinKonfigurasiAturan::query()
                                ->where('status_kepegawaian', $kasus->jenis_asn)
                                ->where('is_aktif', true)
                                ->orderBy('urutan')
                                ->pluck('nama_hukuman', 'id')
                                ->all()),
                        Textarea::make('catatan')->label('Ringkasan Proses / Hasil')->rows(3)->required(),
                    ];
                })
                ->action(function (array $data) use ($kasus): void {
                    /** @var User $aktor */
                    $aktor = Auth::user();
                    try {
                        app(DisiplinWorkflowService::class)->transisiTahap($kasus, $data['ke_tahap'], $aktor, $data);
                        Notification::make()->title('Tahap berhasil diproses, dokumen PDF & notifikasi otomatis dikirim.')->success()->send();
                        $this->refreshFormData(['status_alur']);
                    } catch (Throwable $e) {
                        Notification::make()->title('Validasi Alur Ditolak')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('catat_temuan')
                ->label('Catat Temuan / Bukti WA')
                ->color('warning')
                ->visible($canInternal)
                ->form([
                    DatePicker::make('tanggal_kejadian')->label('Tanggal Kejadian')->displayFormat('d/m/Y')->default(now())->required(),
                    Select::make('jenis_temuan')->label('Jenis')->options([
                        'kontak_pegawai' => 'Upaya Menghubungi (WA/Telp/Surat)',
                        'absensi' => 'Temuan Presensi',
                        'lhk' => 'LHK / e-Kinerja Kosong',
                        'penugasan_lisan' => 'Kunjungan Lapangan / Penugasan',
                        'pemantauan' => 'Hasil Pemantauan Perbaikan',
                    ])->required(),
                    Select::make('kanal_kontak')->label('Kanal Kontak')->options([
                        'wa' => 'WhatsApp',
                        'telepon' => 'Telepon',
                        'tatap_muka' => 'Tatap Muka',
                        'surat' => 'Surat Tertulis',
                    ]),
                    Textarea::make('uraian_fakta')->label('Uraian Fakta')->rows(3)->required(),
                    FileUpload::make('bukti_file')->label('Upload Bukti (Screenshot WA / Foto)')->disk('public')->directory('disiplin/bukti'),
                ])
                ->action(function (array $data) use ($kasus): void {
                    /** @var User $aktor */
                    $aktor = Auth::user();
                    app(DisiplinWorkflowService::class)->catatTemuan($kasus, $aktor, $data);
                    Notification::make()->title('Catatan temuan tersimpan permanen.')->success()->send();
                }),

            Action::make('kirim_nota_kadis')
                ->label('Nota Laporan ke Kadis')
                ->color('info')
                ->visible($canInternal)
                ->form([
                    Textarea::make('isi_ringkas')->label('Laporan Faktual & Permintaan Arahan ke Kepala Dinas')->rows(3)->required(),
                ])
                ->action(function (array $data) use ($kasus): void {
                    /** @var User $aktor */
                    $aktor = Auth::user();
                    $kasus->update([
                        'is_menunggu_arahan_pimpinan' => true,
                        'menunggu_arahan_sejak' => now(),
                    ]);
                    $doc = KasusDisiplinDokumen::create([
                        'kasus_disiplin_id' => $kasus->id,
                        'tahap' => $kasus->status_alur,
                        'jenis_dokumen' => 'nota_laporan_kadis',
                        'nomor_surat' => app(DisiplinWorkflowService::class)->generateNomorSurat($kasus, 'nota_laporan_kadis'),
                        'tanggal_surat' => now()->toDateString(),
                        'isi_ringkas' => $data['isi_ringkas'],
                        'disetujui_pejabat_id' => $aktor->id,
                        'disetujui_pejabat_at' => now(),
                        'locked_at' => now(),
                        'created_by' => $aktor->id,
                    ]);
                    app(DisiplinPdfService::class)->generateAndAttach($kasus, $doc);
                    DisiplinNotifikasiService::kirimNotifDokumenTerbit($kasus, $doc, 'Nota Laporan ke Kepala Dinas');
                    Notification::make()->title('Nota laporan ke Kepala Dinas terkirim (tenggat hukum tetap berjalan).')->success()->send();
                }),

            Action::make('cetak_linimasa')
                ->label('Cetak Linimasa PDF')
                ->color('gray')
                ->visible($canInternal)
                ->url(fn () => route('disiplin.linimasa.pdf', $kasus), shouldOpenInNewTab: true),
        ];
    }
}
