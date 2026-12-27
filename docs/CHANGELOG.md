# Riwayat Pembaruan Fitur SAKTI (`CHANGELOG.md`)

Dokumen ini mencatat seluruh fitur baru dan pembaruan penting sistem SAKTI secara terstruktur setiap kali ada rilis atau penambahan modul.

---

## [2026-12-27] Pembaruan Surat Tugas & Dashboard
- Kirim file PDF Surat Tugas langsung ke WhatsApp (bukan link).
- Unduh PDF Surat Tugas langsung di dalam modal preview tanpa pindah ke halaman login/PWA.
- Hapus halaman kosong sebelum lampiran dan hapus instruksi otomatis di PDF Surat Tugas.
- Mode Surat Tugas Biasa kini menyediakan tombol Pilih Semua/Kosongkan dan menyembunyikan isian Tugas/Alat.
- Riwayat absensi harian tidak ditampilkan pada akhir pekan dan hari libur.

## [2026-12-17] Alur SPJ: Tahap Siap TTD Kadis, Upload Arsip TTD Kadis & Pemeriksaan Bendahara
- Menambahkan kolom `file_spj_ttd` pada tabel `pengajuan_spj` ([2026_12_17_183500_add_file_spj_ttd_to_pengajuan_spj_table.php](file:///c:/laragon/www/sakti/database/migrations/2026_12_17_183500_add_file_spj_ttd_to_pengajuan_spj_table.php)) dan status `siap_ttd_kadis` (*Siap TTD Kadis (Upload Arsip)*) pada [PengajuanSpj.php](file:///c:/laragon/www/sakti/app/Models/PengajuanSpj.php).
- Mengubah transisi setelah **Periksa Berkas PPK** (`menunggu_verifikasi_ppk` / `revisi_ppk`) pada [PengajuanSpjsTable.php](file:///c:/laragon/www/sakti/app/Filament/Resources/PengajuanSpjs/Tables/PengajuanSpjsTable.php) dan [Persetujuan.php](file:///c:/laragon/www/sakti/app/Livewire/Mobile/Persetujuan.php) menjadi `siap_ttd_kadis`, lalu menambahkan aksi **Upload TTD Kadis & Kirim Bendahara** (`file_spj_ttd` wajib) untuk meneruskan berkas ke Bendahara (`menunggu_verifikasi_bendahara`) beserta tab **Menunggu Arsip TTD Kadis** di [ListPengajuanSpjs.php](file:///c:/laragon/www/sakti/app/Filament/Resources/PengajuanSpjs/Pages/ListPengajuanSpjs.php).
- Menampilkan tautan arsip `file_spj_ttd` serta opsi hasil pemeriksaan pada form **Pemeriksaan Berkas Bendahara** di [PengajuanSpjsTable.php](file:///c:/laragon/www/sakti/app/Filament/Resources/PengajuanSpjs/Tables/PengajuanSpjsTable.php) agar Bendahara memeriksa seluruh dokumen yang diunggah sebelum SPJ selesai (`dicairkan`), tanpa mengunci pengajuan SPJ baru di [CreatePengajuanSpj.php](file:///c:/laragon/www/sakti/app/Filament/Resources/PengajuanSpjs/Pages/CreatePengajuanSpj.php).
- Memperbarui [AGENTS.md](file:///c:/laragon/www/sakti/AGENTS.md) dan [SKILL.md](file:///c:/laragon/www/sakti/.agents/skills/sakti-workflow/SKILL.md) sesuai alur tersebut.

## [2026-12-17] Rilis APK SAKTI Mobile v1.4.3+19 (Perbaikan Layar Putih WebView)
- Mengaktifkan `displayWithHybridComposition: true` via `AndroidWebViewWidgetCreationParams` pada [pwa_shell_view.dart](file:///c:/laragon/www/sakti_mobile/lib/ui/features/webview/pwa_shell_view.dart) agar WebView Android tidak merender layar putih polos saat dibuka.
- Mengamankan `_loadInitialPage()` dengan `try/catch` pada pembersihan cookie agar `loadRequest` ke `/mobile/masuk` selalu tereksekusi, menunda dialog izin runtime ke `addPostFrameCallback` tanpa memblokir render awal, serta menambahkan fallback `onHttpError` untuk respons 5xx.
- Menaikkan versi ke `1.4.3+19` di `pubspec.yaml`, memperbarui `apk_url` ke `sakti-mobile-v1.4.3-b19.apk` di [changelog.json](file:///c:/laragon/www/sakti/public/changelog.json), merilis APK ke [sakti-mobile-v1.4.3-b19.apk](file:///c:/laragon/www/sakti/public/downloads/sakti-mobile-v1.4.3-b19.apk), serta menambahkan redirect otomatis `/downloads/sakti-mobile.apk` di [web.php](file:///c:/laragon/www/sakti/routes/web.php).

## [2026-12-17] Rilis APK SAKTI Mobile v1.4.2+18 (Update In-App & Info Rilis Lengkap)
- Memperbarui `MainActivity.kt` dengan `canInstallPackages`, `openInstallSettings`, serta `Intent.ACTION_INSTALL_PACKAGE` + `EXTRA_NOT_UNKNOWN_SOURCE` agar instalasi pembaruan APK berjalan langsung dari dalam aplikasi tanpa terlempar ke browser.
- Memperbarui modal **Pembaruan Wajib** di [pwa_shell_view.dart](file:///c:/laragon/www/sakti_mobile/lib/ui/features/webview/pwa_shell_view.dart) agar membandingkan `latest_version` & `latest_build`, menampilkan judul rilis, tanggal rilis, dan seluruh daftar perubahan dari [changelog.json](file:///c:/laragon/www/sakti/public/changelog.json), serta mengunduh & menginstal [sakti-mobile.apk](file:///c:/laragon/www/sakti/public/downloads/sakti-mobile.apk) otomatis.

## [2026-12-17] Rilis APK SAKTI Mobile v1.4.1+17 (Perbaikan Navigasi Dalam Aplikasi)
- Memperbaiki `onNavigationRequest` pada [pwa_shell_view.dart](file:///c:/laragon/www/sakti_mobile/lib/ui/features/webview/pwa_shell_view.dart) agar sub-frame/iframe (`!request.isMainFrame`), skema internal (`about:`, `data:`, `blob:`, `javascript:`), serta host `www.sakti.sijunjung.go.id` tetap dimuat di dalam WebView aplikasi tanpa terlempar ke browser eksternal.
- Menaikkan versi ke `1.4.1+17` di `pubspec.yaml`, memperbarui [changelog.json](file:///c:/laragon/www/sakti/public/changelog.json), dan merilis APK terbaru ke [sakti-mobile.apk](file:///c:/laragon/www/sakti/public/downloads/sakti-mobile.apk).

## [2026-12-17] Upload Foto Dokumentasi Tim Kreatif Langsung ke Google Drive pada Surat Tugas
- Menambahkan kolom `dokumentasi_drive` pada tabel `surat_tugas` dan method `GoogleDriveEvidenceService::uploadSuratTugasPhoto()` (`Sakti/Surat Tugas/{Tahun}/{Nomor atau Acara}`).
- Membuka akses lihat Surat Tugas `terbit` bagi seluruh anggota Tim Kreatif dan menambahkan tombol **Foto Drive** beserta modal upload foto langsung ke Google Drive pada `/mobile/surat-tugas` ([Index.php](file:///c:/laragon/www/sakti/app/Livewire/Mobile/SuratTugas/Index.php) & [index.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/surat-tugas/index.blade.php)).

## [2026-12-17] Rekap Keikutsertaan Pegawai pada Surat Tugas
- Menambahkan tab **Keikutsertaan Pegawai** pada daftar Surat Tugas (`/mobile/surat-tugas`, khusus pengelola) untuk melihat jumlah keikutsertaan setiap pegawai pada Surat Tugas yang sudah terbit, lengkap dengan filter **Semua**, **Belum Pernah**, **Sudah Ikut**, pencarian nama/bidang, dan urutan otomatis dari yang paling sedikit (`Belum Pernah` di paling atas).
- Menampilkan badge **`Belum pernah`** / **`Nx ikut`** serta mengurutkan otomatis dari yang belum pernah ikut pada pilihan **Personil Tim Kreatif** saat membuat/mengedit Surat Tugas (`/mobile/surat-tugas/buat`).

## [2026-12-17] Perbaikan Notifikasi Ganda Surat Tugas di Android
- Mengubah `SuratTugas::kirimNotifikasiPengajuan()` dan `kirimNotifikasiKeTim()` pada [SuratTugas.php](file:///c:/laragon/www/sakti/app/Models/SuratTugas.php) dari pemanggilan `sendWebPush()` per-user di dalam loop menjadi satu kali batch `PushNotificationService::sendFcmToUsers()` agar `fcm_token` yang sama tidak menerima push ganda.
- Menambahkan proteksi deduplikasi 15 detik (`Cache::add`) pada `PushNotificationService::sendFcmBatch()` di [PushNotificationService.php](file:///c:/laragon/www/sakti/app/Services/PushNotificationService.php) untuk mencegah notifikasi identik muncul ganda di perangkat Android.

## [2026-12-17] Sembunyikan Tombol Kirim Surat Tugas Saat Diajukan & Keterangan Pengajuan Kembali
- Menyembunyikan tombol **Kirim** pada daftar Surat Tugas (`/mobile/surat-tugas`) ketika status sudah `diajukan` (atau `terbit`), serta menampilkan label **Ajukan Kembali** saat status `koreksi`.
- Menampilkan keterangan pengembalian & status **Pernah Dikembalikan • Diajukan Kembali** beserta catatan koreksinya di kartu dan modal detail Surat Tugas.

## [2026-12-17] Validasi Hari Libur & Cuti Bersama pada Pemilihan Tanggal Cuti Satuan
- Menambahkan pengecekan `HariLibur::getInfoHariLibur()` pada `Izin\Form::updatedPickerDate()` agar akhir pekan, hari libur nasional, dan cuti bersama tidak dapat dimasukkan ke pilihan tanggal satuan (`selectedDates`).
- Menambahkan validasi pada `Izin\Form::save()` agar rentang tanggal yang seluruhnya jatuh pada hari libur/akhir pekan/cuti bersama (0 hari kerja efektif) ditolak dengan pesan yang jelas.

## [2026-12-17] Daftar & Filter Atasan Langsung (Pejabat Struktural) di Data Pegawai
- Menambahkan scope `User::scopeAtasanStruktural()` pada [User.php](file:///c:/laragon/www/sakti/app/Models/User.php) yang hanya menyaring pejabat struktural (Kepala Dinas, Sekretaris, Kepala Bidang, dan Kasubbag/Kasubag Kepegawaian; mengecualikan JF).
- Menambahkan tab **Atasan Langsung** di Filament ([ListUsers.php](file:///c:/laragon/www/sakti/app/Filament/Resources/Users/Pages/ListUsers.php)) dan filter chip **Atasan Langsung** di Mobile ([Pegawai.php](file:///c:/laragon/www/sakti/app/Livewire/Mobile/Pegawai.php), [pegawai.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/pegawai.blade.php)), serta membatasi pilihan dropdown **Atasan Langsung** di `UserForm`, `Mobile/Pegawai`, dan `Mobile/Profil` ke pejabat struktural.

## [2026-12-17] Tab & Filter Role Superadmin di Data Pegawai (Filament & Mobile)
- Menambahkan tab **Role Superadmin** pada [ListUsers.php](file:///c:/laragon/www/sakti/app/Filament/Resources/Users/Pages/ListUsers.php) (Filament) dan filter chip **Role Superadmin** pada [Pegawai.php](file:///c:/laragon/www/sakti/app/Livewire/Mobile/Pegawai.php) (Mobile) khusus untuk `super_admin` / `superadmin`.
- Menyesuaikan query [UserResource.php](file:///c:/laragon/www/sakti/app/Filament/Resources/Users/UserResource.php) dan [UsersTable.php](file:///c:/laragon/www/sakti/app/Filament/Resources/Users/Tables/UsersTable.php) agar pegawai yang tidak sengaja berubah menjadi role `super_admin` tetap terlihat dan dapat diubah kembali role-nya.

## [2026-12-17] Pengaturan Aktif/Nonaktif Per Tab (BerAKHLAK & Izin/Cuti)
- Menambahkan pengaturan aktif/nonaktif per tab pada `PengaturanAplikasi::DEFAULT_MODULES` dan modal **Pengaturan Modul & Card** untuk:
  - **Tab di Dalam BerAKHLAK**: `berakhlak_tab_materi`, `berakhlak_tab_kegiatan`, `berakhlak_tab_konsultasi`, `berakhlak_tab_pelanggaran` (juga dapat di-toggle langsung dari bar Superadmin di `/mobile/disiplin`).
  - **Tab di Dalam Izin & Cuti**: `izin_tab_saya`, `izin_tab_verifikasi`, `izin_tab_daftar`.
- Tab yang dinonaktifkan otomatis tersembunyi untuk pegawai biasa, sementara Superadmin tetap dapat melihatnya dengan label `OFF`.

## [2026-12-17] Pengelompokan Pengaturan Modul & Saklar Aktif/Nonaktif BerAKHLAK
- Mengelompokkan modal **Pengaturan Modul & Card** ([pengaturan-modul.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/profil/modals/pengaturan-modul.blade.php)) ke dalam 3 kotak fungsi (**Absensi & Kehadiran**, **Kinerja & Pembinaan ASN**, **Kepegawaian, Administrasi & Keuangan**) beserta **Card Dashboard**, serta menambahkan saklar **BerAKHLAK & Pembinaan ASN** (`pembinaan_disiplin`).
- Menambahkan tombol **Aktifkan / Nonaktifkan** khusus Superadmin langsung di halaman `/mobile/disiplin` (`Index::toggleModulBerakhlak()`); saat nonaktif, pegawai biasa tidak melihat tombol BerAKHLAK dan dialihkan ke dashboard dengan notifikasi, sementara Superadmin tetap bisa mengakses untuk persiapan dengan penanda `OFF`.

## [2026-12-17] Sub-Tab Pelanggaran Belum Diproses & Sudah Diproses
- Menghapus panel **Simulasi Pelanggaran Disiplin (Khusus Superadmin)** pada tab **Pelanggaran** (`/mobile/disiplin`).
- Memisahkan tampilan tab **Pelanggaran** menjadi dua sub-tab: **Belum Diproses** (penjaringan absensi siap validasi) dan **Sudah Diproses** (daftar pelanggaran yang sedang berjalan, selesai, atau dibatalkan).

## [2026-12-17] Pengalihan Global Akses Terbatas (403) ke Halaman yang Dapat Diakses
- Memperbarui exception handler global di [bootstrap/app.php](file:///c:/laragon/www/sakti/bootstrap/app.php) agar setiap `AuthorizationException` atau HTTP `403` pada request web (termasuk navigasi `wire:navigate`) otomatis mengalihkan user ke halaman yang dapat diakses (`/admin` untuk pengelola panel atau `mobile.dashboard` untuk pegawai) disertai notifikasi informasi bahwa halaman sebelumnya tidak tersedia untuk diakses.

## [2026-12-17] Pengayaan Analisis Risiko Penjaringan Absensi & Tombol Batalkan di Indeks
- Memperkaya `DisiplinWorkflowService::jaringAbsensiSemuaBulan()` dengan **Ambang & Saran Hukuman**, **Kewenangan Hierarki** (`Atasan Langsung`, `Kepala OPD`, `PPK`), **Status Tindak Lanjut** (`Belum Diproses`, `Dalam Pembinaan`, `Dalam Pemeriksaan`, `Sudah Diputus`), **Tanggal Alpa Terakhir**, **Tren 3 Bulan Terakhir** (`Memburuk`, `Membaik`, `Stabil`), **Keterangan Verifikasi Data/Pemutihan**, dan **Penanda Khusus PPPK Paruh Waktu**.
- Menambahkan urutan prioritas risiko serta filter **Bidang**, **Jenis ASN**, **Ambang Hukuman**, dan **Status Tindak Lanjut** di tab **Pelanggaran** (`/mobile/disiplin`), menghapus tombol **Buat Draf Semua** demi keamanan validasi per pegawai, dan menempatkan tombol **Batalkan** langsung pada kartu indeks (bukan di dalam modal detail).

## [2026-12-17] Detail Penjaringan Absensi & Pembatalan Pelanggaran Dengan Alasan
- Menjadikan setiap kartu **Penjaringan Absensi** di tab **Pelanggaran** (`/mobile/disiplin`) dapat diklik untuk membuka modal detail rincian tanggal alpa per bulan, total alpa/terlambat, dan atasan langsung.
- Menambahkan fitur **Batalkan Pelanggaran** wajib alasan (`DisiplinWorkflowService::batalkanPenjaringan()` dan `batalkanPelanggaran()`) baik dari modal detail penjaringan maupun dari halaman detail pelanggaran (`Show.php`).

## [2026-12-17] Penjaringan Absensi Semua Bulan & Pembatasan Akses Tab Kasus
- Menambahkan `DisiplinWorkflowService::jaringAbsensiSemuaBulan()` untuk menjaring data absensi seluruh pegawai PNS/PPPK di semua bulan tahun berjalan (Januari–Desember), merinci alpa dan keterlambatan per bulan, serta menotalkannya setelah pemutihan hari libur, izin/cuti, dinas luar, dan surat tugas.
- Menampilkan hasil penjaringan pegawai berkasus otomatis pada tab **Kasus** (`/mobile/disiplin`) lengkap dengan rincian per bulan, total tahunan, tombol **Proses Kasus**, dan **Buat Draf Semua**.
- Membatasi visibilitas & akses tab **Kasus** hanya untuk **Superadmin**, **Admin**, dan **Pimpinan / Pimpinan Bidang** (pegawai biasa tidak dapat melihat atau membuka tab Kasus).

## [2026-12-17] Akses Penuh Superadmin & Pimpinan pada Proses Tahap Kasus Disiplin
- Menambahkan dukungan role `superadmin`, `admin`, `kadis`, `sekretaris`, serta `Kepala Bidang` (sesuai bidangnya) pada [KasusDisiplinPolicy.php](file:///c:/laragon/www/sakti/app/Policies/KasusDisiplinPolicy.php), [KasusDisiplinResource.php](file:///c:/laragon/www/sakti/app/Filament/Resources/KasusDisiplins/KasusDisiplinResource.php), dan [Index.php](file:///c:/laragon/www/sakti/app/Livewire/Mobile/Disiplin/Index.php) agar Superadmin dan pimpinan terkait dapat melihat sekaligus memproses seluruh tahap kasus disiplin.

## [2026-12-17] Tab Daftar Pengajuan pada Jadwal WFH Jumat (Filament)
- Memisahkan tabel daftar pegawai (`JadwalWfhPage`) dan tabel daftar pengajuan (`App\Livewire\Filament\JadwalWfhApprovalTable`) menggunakan komponen Livewire Table Filament 5 terpisah agar state tabel tidak bentrok.
- Menambahkan tab **Daftar Pengajuan** di [JadwalWfhPage](file:///c:/laragon/www/sakti/app/Filament/Pages/JadwalWfhPage.php) & [jadwal-wfh-page.blade.php](file:///c:/laragon/www/sakti/resources/views/filament/pages/jadwal-wfh-page.blade.php) lengkap dengan kolom status (`Menunggu Persetujuan`, `Disetujui`, `Ditolak`), pengaju, pemroses, catatan Kadis, aksi **Buat Pengajuan Manual**, **Ajukan Ulang**, dan **Hapus**.

## [2026-12-17] Fitur Simulasi Kasus Disiplin Khusus Superadmin
- Menambahkan panel **Simulasi Kasus Disiplin (Khusus Superadmin)** pada tab Kasus `/mobile/disiplin` untuk membuat kasus simulasi PNS/PPPK (beserta jumlah hari alpa) dan menghapus ulang kasus simulasi dengan tombol ikon `delete`.

## [2026-12-17] Catatan Penolakan & Pengajuan Ulang Jadwal WFH
- Menambahkan input wajib catatan penolakan saat Kepala Dinas menolak pengajuan Jadwal WFH di [Persetujuan.php](file:///c:/laragon/www/sakti/app/Livewire/Mobile/Persetujuan.php) & [persetujuan.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/persetujuan.blade.php) beserta notifikasi ke pengaju.
- Menampilkan catatan penolakan dan tombol **Ajukan Ulang Kadis** pada halaman [/mobile/jadwal-wfh](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/jadwal-wfh.blade.php).

## [2026-12-17] Penguncian Tanggal Dugaan Diketahui & Riwayat Bukti Antar Tahap
- Mengunci `tanggal_dugaan_diketahui` dan `sumber_diketahui` pada `KasusDisiplin::booted()` agar tidak dapat diubah diam-diam.
- Menampilkan riwayat presensi tahun berjalan serta daftar temuan dan bukti tahap sebelumnya pada halaman detail kasus [show.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/disiplin/show.blade.php).

## [2026-12-17] Tampilan Read-Only Tahapan yang Sudah Dilalui
- Menambahkan `DisiplinWorkflowService::daftarTahapDenganStatus()` dan menampilkannya sebagai jejak tahapan read-only serta opsi `disabled` bertanda `[Sudah Dilalui]` / `[Tahap Saat Ini]` / `[Dilewati]` pada dropdown proses tahap di [show.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/disiplin/show.blade.php).

## [2026-12-17] Pengisian Otomatis Formulir Tahap Disiplin dari Data Sistem
- Menambahkan `DisiplinWorkflowService::ringkasanDataOtomatis()` yang mengisi otomatis data kepegawaian (nama, NIP, pangkat/golongan, jabatan, bidang, atasan, jenis ASN), daftar tanggal alpa, alpa kumulatif tahun berjalan, LHK terakhir, temuan sebelumnya, saran tahap, nomor surat per bidang, dan draf ringkasan di Mobile (`Show.php`) maupun Filament (`ViewKasusDisiplin.php`).
- Menambahkan kolom `alasan_koreksi` yang tercatat di audit trail `kasus_disiplin_status_logs` bila atasan mengoreksi data otomatis.

## [2026-12-17] Penguncian Pembinaan Awal vs Proses Formal & LHP Bersyarat
- Menandai tahap 2–4 sebagai Pembinaan Awal Manajerial dan batas klarifikasi 3 hari kerja sebagai Keputusan Desain pada `KasusDisiplin::TAHAP_LABELS`.
- Menolak penutupan `selesai_pembinaan` bila alpa kumulatif sudah mencapai $\ge 3$ hari (`DisiplinWorkflowService::transisiTahap()`).
- Menyatukan daftar opsi tahap sah pada `DisiplinWorkflowService::opsiTahapBerikutnya()` (otomatis melewati LHP bila pemeriksa = pejabat penghukum dan menyembunyikan opsi penutupan bila alpa $\ge 3$ hari) untuk Filament maupun Mobile.

## [2026-12-17] Penomoran Surat Otomatis Per Bidang, Deteksi Alpa Kumulatif, & Bahasa Resmi PDF
- Menambahkan penomoran surat dinas otomatis per bidang (`800.1.6.2/{URUT}/{KODE}/{BIDANG}/{TAHUN}`) pada `DisiplinWorkflowService::generateNomorSurat()`.
- Menambahkan `DisiplinWorkflowService::deteksiOtomatisPresensiTahunBerjalan()` dan tombol **Deteksi Presensi Tahun Berjalan** di Filament untuk membuat draf temuan (`deteksi`) beserta pemutihan dan notifikasi saran ke atasan langsung tanpa menjatuhkan hukuman otomatis.
- Memperbarui seluruh template cetak PDF (`disiplin-dokumen`, `disiplin-linimasa`, `disiplin-laporan-triwulan`, `pembinaan-kegiatan-daftar-hadir`) agar memakai bahasa Indonesia resmi kedinasan (EYD, hitam-putih, struktur Menimbang/Mengingat/Memutuskan/Menetapkan, bebas frasa klise AI).

## [2026-12-17] Warna Teks Kuning/Amber Mode Gelap Diubah ke Putih
- Menambahkan aturan CSS pada [mobile-styles.blade.php](file:///c:/laragon/www/sakti/resources/views/components/layouts/partials/mobile-styles.blade.php) agar seluruh teks kuning/amber (`text-amber-*`, `text-yellow-*`) di dalam `.content-area` saat mode gelap (`html.dark`) tampil putih (`#FFFFFF`) sehingga kontras terbaca jelas.

## [2026-12-17] Badge Notifikasi Kasus Disiplin Langsung di Tombol BerAKHLAK
- Menghapus banner atas Beranda dan memindahkan notifikasi kasus disiplin aktif menjadi badge angka merah langsung di tombol **BerAKHLAK** (eksklusif untuk pegawai ybs & pejabat pembinanya, langsung menuju tab Kasus).

## [2026-12-17] Tombol Icon Ubah Tema Sticky di Header Global Mobile
- Memindahkan tombol **Ubah Tema (Dark/Light)** keluar dari modal Pengaturan Aplikasi menjadi tombol ikon bulat sticky (`dark_mode`/`light_mode`) di header global [mobile.blade.php](file:///c:/laragon/www/sakti/resources/views/components/layouts/mobile.blade.php) agar selalu mudah diakses di seluruh halaman.

## [2026-12-17] Pembatasan Penerima Notifikasi Konsultasi
- Menghapus `super_admin`, `admin`, dan `admin_kepegawaian` dari penerima notifikasi konsultasi di `DisiplinNotifikasiService::kirimNotifKonsultasi()` sehingga hanya dikirim ke **Kepala Bidang terkait** dan **Kepala Dinas** (`pa`).

## [2026-12-17] Perbaikan Kontras Dark Mode & Icon Button Android di Izin Cuti
- Memperbaiki kontras teks & latar mode gelap pada kotak `Cuti Bersamaan` di [izin/index.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/izin/index.blade.php) serta header `Daftar Pengajuan` & badge jumlah data pada [scroll-list.blade.php](file:///c:/laragon/www/sakti/resources/views/components/mobile/scroll-list.blade.php).
- Mengubah tombol `Surat PDF` dan `Batalkan Cuti` menjadi icon button bulat ala Android (`print`, `block`).

## [2026-12-17] Prioritas Notifikasi & Banner Utama Kasus Disiplin Eksklusif
- Membatasi notifikasi kasus disiplin (`DisiplinNotifikasiService`) hanya kepada pegawai yang bersangkutan dan pejabat pembinanya (atasan langsung, pejabat pemeriksa, pejabat penghukum); user lain tidak menerima notifikasi.
- Menampilkan banner peringatan utama di Beranda Mobile (`Dashboard.php` & `dashboard-rhoe.blade.php`) secara eksklusif hanya untuk pegawai yang bersangkutan dan pejabat pembinanya.

## [2026-12-17] Standardisasi Icon Button Android pada Seluruh Halaman Mobile
- Mengubah tombol aksi Print/PDF, Download, Edit, dan Hapus menjadi tombol ikon bulat ala Android (`material-symbols-rounded`) pada [surat-tugas/index.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/surat-tugas/index.blade.php), [izin/index.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/izin/index.blade.php), [disiplin/index.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/disiplin/index.blade.php), dan [disiplin/show.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/disiplin/show.blade.php).

## [2026-12-17] Tombol Aksi Icon-Only ala Android Material di Kartu Kegiatan
- Mengubah tombol teks panjang (`Cetak Daftar Hadir (PDF)`, `Edit`, `Hapus`) menjadi ikon bulat kompak (`print`, `edit`, `delete`) di pojok kanan atas kartu kegiatan pada [index.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/disiplin/index.blade.php).

## [2026-12-17] Perbaikan Pemutihan Dinas Luar & Surat Tugas pada DisiplinWorkflowService
- Memperbaiki query pemutihan di `DisiplinWorkflowService::evaluasiPemutihanTanggal()` agar membaca `dinas_luars.pegawai_ids` (JSON) & `created_by`, serta relasi `SuratTugas::pegawais()` sesuai skema database SAKTI.

## [2026-12-17] Optimasi Kecepatan Perpindahan Tab & Detail BerAKHLAK
- Mengubah query di `App\Livewire\Mobile\Disiplin\Index::render()` menjadi lazy per tab aktif (tidak lagi mengeksekusi query 4 tab sekaligus pada setiap klik tab).
- Mengoptimalkan `App\Livewire\Mobile\Disiplin\Show::render()` dengan `loadMissing()` dan hanya memuat daftar aturan hukuman saat kasus masih aktif diproses.

## [2026-12-17] Fitur Edit & Hapus Kegiatan Beserta Daftar Peserta
- Menambahkan tombol **Edit** dan **Hapus** jadwal kegiatan di tab Kegiatan `/mobile/disiplin` maupun di Filament `PembinaanKegiatanResource`.
- Penghapusan kegiatan otomatis menghapus seluruh data kehadiran peserta (`pembinaan_kegiatan_pesertas`) dan bukti terkait.

## [2026-12-17] Jadwal Kegiatan, Notifikasi Massal, TTD Saat Dimulai & Cetak Daftar Hadir PDF
- Menyederhanakan pembuatan kegiatan menjadi **Buat Jadwal Kegiatan** (dengan jam mulai & selesai) yang otomatis mengirim notifikasi ke seluruh ASN (`DisiplinNotifikasiService::kirimNotifJadwalKegiatan`).
- Membuka tombol **Tanda Tangan Kehadiran** hanya saat jadwal dimulai, menampilkan daftar nama pegawai yang hadir di kartu kegiatan & histori kehadiran pribadi user, serta menyediakan cetak PDF Daftar Hadir & Kegiatan (`/pembinaan/kegiatan/{kegiatan}/pdf`).

## [2026-12-17] Tombol Tunggal BerAKHLAK dengan Logo Resmi
- Menggabungkan kembali tombol menu Beranda menjadi satu tombol **BerAKHLAK** menggunakan logo resmi (`public/images/berakhlak-logo.png`).

## [2026-12-17] Form Buat Kegiatan Pembinaan di Mobile
- Menambahkan tombol/form lipat `+ Catat Kegiatan Pembinaan / Pembekalan` langsung di tab **Kegiatan** pada `/mobile/disiplin` untuk Pimpinan/Kabid/Sekretaris/Admin (selain dari panel Admin Filament `/admin/pembinaan-kegiatans`).
- Memperbaiki tampilan `&amp;` menjadi `&` pada judul `<x-mobile.page-header>` di `index.blade.php`.

## [2026-12-17] Penyesuaian Opsi Jenis Tiket Konsultasi
- Menghapus opsi `Keberatan / Klarifikasi Penugasan` pada form Konsultasi & Pengaduan di [index.blade.php](file:///c:/laragon/www/sakti/resources/views/livewire/mobile/disiplin/index.blade.php) & [Index.php](file:///c:/laragon/www/sakti/app/Livewire/Mobile/Disiplin/Index.php) agar sesuai kewajiban ASN menaati perintah kedinasan yang sah.

## [2026-12-17] Sinkronisasi Otomatis 12 Infografis PNG Bank Materi
- Menyambungkan 12 file PNG dari `docs/png/` ke `pembinaan_materis.file_gambar` melalui `PembinaanDisiplinSeeder` dan migration `2026_12_17_002800_sync_bank_materi_png.php` agar langsung tampil di lokal maupun server online.
- Menampilkan pratinjau infografis PNG langsung di kartu Materi pada `/mobile/disiplin`.

## [2026-12-17] Pemisahan Menu Konsul & Materi dan Pembinaan ASN
- Memisahkan menu Beranda Mobile menjadi **Konsul & Materi** (`mobile.konsultasi`, ikon `support_agent`) dan **Pembinaan ASN** (`mobile.disiplin`, ikon `verified_user` menggantikan `gavel`) serta menambahkan banner penjelas ramah yang dapat ditutup pada `/mobile/disiplin`.

## [2026-12-17] Perbaikan UI/UX Dark & Light Mode Mobile Disiplin ASN
- Menyelaraskan header `/mobile/disiplin` dan `/mobile/disiplin/kasus/{id}` menggunakan komponen `<x-mobile.page-header>` dan segmented tab bar kontras tinggi untuk mode terang maupun mode gelap.
- Menambahkan empty-state yang jelas pada tab Materi saat bank materi belum diisi.

## [2026-12-17] Pembebasan Akun Sistem Superadmin
- Membebaskan `superadmin@gmail.com` dari atribut kepegawaian (`bidang_id`, `jabatan_id`, `jadwal_kerja_id`, `atasan_id`, `status_kepegawaian`, `wfh_group`, `jf_id` di-null-kan otomatis pada model `User` dan migration).

## [2026-12-16] Log Error Server (Superadmin)
- Menambahkan halaman Filament **Log Error Server** (`App\Filament\Pages\LogErrorServer`) di grup `Pengaturan` khusus `super_admin`/`superadmin`.
- Membaca tail 400 KB terakhir dari `storage/logs/*.log` secara cepat, mendukung filter level (`ERROR`, `CRITICAL`, `WARNING`, `INFO`, `ALL`), pencarian pesan, toggle stack trace, unduh file log, dan bersihkan log.

## [2026-12-16] Modul Pembinaan & Disiplin ASN (PNS & PPPK)
- **Database & Seeder**:
  - 14 tabel baru pada `database/migrations/2026_12_16_150000_create_pembinaan_disiplin_tables.php` + kolom `users.status_perpanjangan_perjanjian`.
  - Seeder `PembinaanDisiplinSeeder`: konfigurasi aturan PNS (PP 94/2021 & PerBKN 6/2022) terpisah dari PPPK/PPPK Paruh Waktu (PP 49/2018 Pasal 51–52, status lokal belum terkonfirmasi), 12 Bank Materi Pembekalan (BerAKHLAK, Kewajiban/Larangan, Jam Kerja, Penegakan, Zero Tolerance), kuis, dan contoh kasus lengkap.
- **Alur Terkunci & Layanan (`DisiplinWorkflowService`, `DisiplinPdfService`, `DisiplinNotifikasiService`, `LaporanTriwulanService`)**:
  - Validasi server-side 11 tahap disiplin, pengecualian `kontrak`, pemutihan otomatis hari libur/cuti/izin/dinas luar/surat tugas.
  - Panggilan pemeriksaan minimal 7 hari kerja sebelum pemeriksaan (PerBKN 6/2022 Pasal 34); LHP otomatis dilewati bila pemeriksa = pejabat penghukum (PerBKN 6/2022 Pasal 36 ayat (7)).
  - Penerbitan PDF otomatis per tahap (BA Pembinaan, Teguran, Panggilan, BAP, LHP, SK Hukuman, Penyampaian, Nota Kadis, Linimasa) + notifikasi otomatis via `PushNotificationService`.
  - Gerbang kelengkapan bukti kegiatan pembinaan (tidak bisa ditutup sebelum bukti wajib lengkap).
  - Ruang Konsultasi & Pengaduan Rahasia (identitas pelapor terlindungi dari terlapor; notifikasi otomatis ke Kepala Bidang terkait, Kepala Dinas, dan Admin Kepegawaian).
  - Laporan Triwulan otomatis ke PPK c.q. Kepala BKPSDM (terpisah PNS & PPPK, ekspor PDF & Excel, persetujuan Kepala Dinas).
- **Antarmuka**:
  - 6 Filament Resource di grup `Pembinaan & Disiplin ASN` + toggle `modul_aktif.pembinaan_disiplin` & `notifikasi_aktif.pembinaan_disiplin`.
  - Halaman Mobile `/mobile/disiplin` (Materi + PDF + Baca + Kuis, Kegiatan + Absen Digital, Konsultasi Rahasia, Kasus), `/mobile/disiplin/kasus/{kasus}`, menu Beranda, dan tombol `Klarifikasi` di Statistik Absensi.
