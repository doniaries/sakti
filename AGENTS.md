# Pedoman & Aturan Pengembangan (AGENTS.md)

Dokumentasi proyek **SAKTI (Sistem Administrasi Kinerja Terintegrasi)** tersusun rapi dalam 4 dokumen utama di folder `docs/`:

1. [docs/PRD.md](docs/PRD.md) — Bisnis proses, aktor/role, dan spesifikasi seluruh fitur & modul.
2. [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) — Standar UI, palet warna resmi Filament, badge, Mobile PWA, dan format PDF.
3. [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — Stack teknologi, struktur folder, dan alur data sistem.
4. [docs/AGENTS.md](docs/AGENTS.md) — SOP lengkap aturan koding AI Agent.
5. [docs/ROLE_JABATAN_GUIDE.md](docs/ROLE_JABATAN_GUIDE.md) — Panduan resmi Role, Jabatan, Bidang, `anggaran_role`, dan Pembagian Tugas.

---

## Ringkasan Aturan Wajib (Non-Negotiable)

- **Stack**: PHP 8.3+, Laravel 12/13, Filament 4.x/5.x, Livewire 3/4, MySQL 8.0+. **DILARANG** menghasilkan sintaks Filament 2/3.
- **Namespace Filament 4/5**:
  - Layout (`Section`, `Grid`, `Group`, `Tabs`, `Wizard`, `EmbeddedTable`, `Get`, `Set`) wajib dari `Filament\Schemas\Components\*`.
  - Input (`TextInput`, `Select`, `DatePicker`, `Textarea`, `FileUpload`, `Repeater`, `Toggle`, dll.) dari `Filament\Forms\Components\*`.
- **Signature Resource**: `form(Schema $schema): Schema` dan `table(Table $table): Table`, dengan pemisahan `Schemas/`, `Tables/`, `Pages/`, `Widgets/`.
- **Native Murni & Anti-Over-Engineering**: Gunakan komponen native Filament; jangan buat Blade/HTML/CSS custom untuk CRUD atau tabel standar.
- **Lokalisasi Indonesia**: `DatePicker::displayFormat('d/m/Y')`, `DateTimePicker::displayFormat('d/m/Y H:i')`, `TextColumn::date('d/m/Y')`.
- **Query & Type Hinting**: Gunakan `Model::query()`, `modifyQueryUsing()` dengan eager loading, `->all()` pada `Select::options()`, serta anotasi `/** @var \App\Models\User|null $user */` saat memakai `Auth::user()`.
- **Best Practice Kode**: Tulis kode bersih dan mudah dirawat (DRY, fungsi ringkas satu tanggung jawab, *early return*, hindari duplikasi logika maupun N+1 query).
- **Anti-Slop, Akurat & Reusable (WAJIB)**: Dilarang membuat kode *slop*, mengarang API/method/kolom yang tidak ada, atau melakukan *over-engineering* yang berlebihan. Seluruh modal dan komponen UI berulang wajib menggunakan komponen *reusable* (seperti `<x-mobile.rhoe-modal>` untuk mobile atau komponen native Filament) agar **DRY**, konsisten, ringan, dan tampil profesional.
- **Bahasa Kode & Konsistensi Database**: Dilarang menulis kalimat *slop* atau klise AI pada label UI, pesan notifikasi, maupun komentar kode. Seluruh teks wajib memakai bahasa Indonesia yang lugas, jelas, dan konsisten dengan istilah/nama kolom/status resmi pada database.
- **Sinkronisasi Lintas Platform (Web ↔ Flutter/Capacitor)**: Jika perubahan di SAKTI Web membutuhkan penyesuaian di **SAKTI Flutter** (`c:\laragon\www\sakti_mobile`) atau **Capacitor**, langsung kerjakan sekalian agar tetap sinkron.
- **Arsitektur `sakti_mobile` (Flutter Hybrid Shell)**: Aplikasi Android `sakti_mobile` menggunakan Flutter sebagai *shell* native (`PwaShellView`) untuk izin Android, suara notifikasi (`sakti_notif.mp3`), Google Sign-In, sidik jari, `SharedPreferences` (penyimpanan kredensial lintas update), dan *in-app updater*, sedangkan seluruh UI dimuat dari web PWA SAKTI (`/mobile/masuk`). Saat mode **Debug (`kDebugMode`)**, WebView otomatis mengarah ke server lokal (`10.0.2.2` / `SAKTI_DEBUG_URL`) agar data produksi tetap aman; saat **Release**, otomatis mengarah ke `https://sakti.sijunjung.go.id/mobile/masuk`.
- **Rilis & Update APK Flutter**: Setiap perubahan native pada `sakti_mobile` (suara notifikasi `res/raw/`, permission, plugin, atau shell WebView) wajib disertai checklist rilis: naikkan `version:` (`versionName+versionCode`) di `c:\laragon\www\sakti_mobile\pubspec.yaml`, perbarui `latest_version`, `min_version`, `latest_build`, dan entri teratas `releases` di `public/changelog.json`, serta unggah APK hasil build ke `public/downloads/sakti-mobile-v{versionName}-b{versionCode}.apk` (hapus file APK versi lama) dan perbarui `apk_url` di `public/changelog.json` agar modal *in-app update* (`PwaShellView::_checkAppUpdate`) langsung memicu pembaruan di perangkat user.
- **Dokumentasi Update Otomatis (`docs/CHANGELOG.md`)**: Setiap selesai membangun fitur baru atau perubahan penting di SAKTI, AI Agent wajib langsung mencatat tanggal, ringkasan fitur, file utama, dan dampak modul pada [docs/CHANGELOG.md](docs/CHANGELOG.md) (serta `public/changelog.json` bila menyangkut rilis mobile) sebelum melakukan `git commit`.
- **Modul Pembinaan & Disiplin ASN**: Mempedomani [docs/modul-pembinaan-disiplin-sakti.md](docs/modul-pembinaan-disiplin-sakti.md). Hanya berlaku untuk PNS dan PPPK (`kontrak` dikecualikan), memisahkan aturan/template PNS (PP 94/2021 & PerBKN 6/2022) dan PPPK (PP 49/2018 Pasal 51–52), mengunci alur 11 tahap di `DisiplinWorkflowService` (panggilan $\ge 7$ hari kerja sebelum pemeriksaan, LHP hanya bila pejabat penghukum > pemeriksa, pengingat 30 hari Perbup 28/2022 tidak masuk konsideran PDF), menerbitkan PDF & notifikasi otomatis, melindungi identitas pelapor konsultasi/pengaduan, dan menyusun laporan triwulan PPK c.q. BKPSDM.
- **Alur SPJ & Arsip TTD Kadis**: Persetujuan di sistem hanya sampai **Kabid / PPTK** pada tahap Surat Pesanan (`diajukan` → `menunggu_realisasi`). Setelah pembuat SPJ melengkapi berkas, **PPTK** dan **PPK** melakukan **pemeriksaan berkas** (`Periksa Berkas`), lalu setelah PPK (`menunggu_verifikasi_ppk` → `siap_ttd_kadis`), pembuat SPJ memintakan tanda tangan Kadis di luar sistem dan mengunggah scan SPJ bertanda tangan Kadis (`file_spj_ttd`) lewat aksi **Upload TTD Kadis & Kirim Bendahara** sehingga status diteruskan ke **Bendahara** (`menunggu_verifikasi_bendahara`). Bendahara memeriksa seluruh dokumen yang diunggah beserta arsip TTD Kadis sebelum menyelesaikan SPJ (`dicairkan`), dan pembuatan SPJ baru tidak dikunci.
- **Hierarki & Pengelompokan Pimpinan (Acuan Tetap)**:
  - **Pimpinan Tertinggi**: Kepala Dinas (`kadis` / `kepala_dinas` / `pa`).
  - **Pimpinan Menengah**: Sekretaris (`sekretaris`) dan Kepala Bidang (`kabid`).
  - **Pimpinan Bawah**: Jabatan Fungsional (`jf` / `kasi`).
- **Aturan Cuti Tahunan PNS & PPPK (Pedoman Internal Agent — Jangan Ditampilkan di UI Sistem)**:
  - **Hak Tahunan**: 12 hari kerja/tahun (PPPK berlaku untuk masa perjanjian kerja > 2 tahun). Boleh tidak berurutan, minimal 1 hari kerja, formulir terpisah per rentang tanggal, tanpa kuota bulanan (penilaian berdasarkan kekuatan pegawai unit kerja).
  - **Carry-Over PNS (PP 11/2017 Pasal 313–314 & PerBKN 24/2017)**: Tanpa penangguhan resmi, sisa terbawa maksimal 6 hari (total tahun berikutnya maks. 18 hari kerja; lebih dari 6 hari hangus). Sisa terbawa penuh hanya jika ada penangguhan resmi karena kepentingan dinas mendesak (maks. 1 tahun, wajib diputuskan sebelum akhir tahun berjalan).
  - **Carry-Over PPPK (PerBKN 7/2022 Pasal 7)**: Sisa terbawa maksimal 6 hari kerja (total maks. 18 hari kerja/tahun), dicatat terpisah dari PNS.
  - **Saldo & Status**: Cuti yang tidak diambil tidak dibuatkan pengajuan ditolak (cukup dicatat sebagai sisa). Penangguhan (*cuti tunda*) hanya dibuat jika diajukan pegawai lalu ditangguhkan PyBMC. Hanya status **disetujui** yang mengurangi saldo; status **ditolak/tidak_disetujui** dan **ditangguhkan** tidak mengurangi saldo.
  - **Alur Persetujuan & Formulir**: Atasan langsung memberi pertimbangan (Bagian VII); keputusan akhir & penangguhan oleh PyBMC (Bupati atau pejabat penerima delegasi tertulis seperti Kadis/Kabid terdelegasi; persetujuan Kabid tanpa delegasi bukan keputusan akhir). Formulir mengikuti format resmi Anak Lampiran 1.b PerBKN 24/2017 tanpa menambah kolom/halaman di luar format resmi.
- **Aturan Lokasi Presensi Tambahan (Upacara, Wirid KORPRI, dll.)**: Admin dapat mengatur lokasi acara untuk hari berikutnya kapan saja termasuk hari libur melalui `/mobile/pengaturan-lokasi`. Jika mode **Eksklusif / Pengganti Kantor Utama** aktif pada rentang tanggal & jam acara tertentu, absen di Kantor Utama terkunci (wajib di lokasi acara), lalu otomatis kembali normal ke Kantor Utama setelah jam acara berakhir.
- **Verifikasi & Respon**: Jalankan `php -l` dan `php artisan optimize:clear`, cek commit yang belum ter-push, commit perubahan baru lalu push (`git push`), dan jawab ringkas (Ringkasan Poin Perubahan, File yang Diubah, Command, serta **Git Commit & Push** dalam blok kode yang siap di-copy).
- **Mode Kerja Manual (Hentikan Sementara Commit & Push)**: Gunakan branch **`dev`** (pengembangan) terpisah dari **`main`** (stabil/produksi). Pengembangan dan `git commit` / `git push origin dev` dilakukan di branch `dev` tanpa memicu auto-deploy ke server. Saat siap rilis ke server produksi, gabungkan ke `main`: `git switch main && git merge dev && git push origin main && git switch dev`.
- **Kebersihan Background Task & Log**: Hindari menjalankan perintah *verbose* berulang di background, gunakan `--quiet` / `-q` jika output tidak diperlukan, jalankan perintah pendek secara sinkron (`WaitMsBeforeAsync` cukup), dan hentikan daemon/dev server segera setelah verifikasi selesai agar log tidak membengkak.

---

## Standar Skill Wajib (Otomatis)

Tanpa perlu memanggil `/nama-skill`, AI Agent wajib selalu mempedomani standar berikut:

- **Anti-Slop (`antislop`, `antislop-code`, `antislop-human`)**: Tulis kode bersih tanpa komentar generik/AI-slop, tanpa abstraksi berlebihan, dan berikan penjelasan yang ringkas serta natural.
- **UI/UX & Mobile (`ryux`, `better-ui`, `mobile-design`)**: Desain modern, bersih, mobile-first, konsisten dalam spacing, radius, kontras, serta nyaman digunakan di layar sentuh.
- **Filament Pro & Livewire (`filament-pro`, `livewire-development`)**: Gunakan pola Filament 4/5 & Livewire 3/4 terbaru, pisahkan `Schemas/`, `Tables/`, `Pages/`, `Widgets/`, dan hindari N+1 query.
- **Tailwind CSS (`tailwind-patterns`)**: Gunakan utility Tailwind CSS v4 secara konsisten untuk styling komponen web maupun mobile PWA tanpa CSS custom yang tidak perlu.

---

## Standar UX Wajib (Mobile & Web)

1. **Label input selalu terlihat**: Dilarang memakai `placeholder` sebagai pengganti `<label>`. Label wajib tetap tampil meski input sudah terisi.
2. **Pesan error informatif**: Dilarang menampilkan pesan generik seperti `"Terjadi kesalahan"`. Jelaskan apa yang gagal dan apa langkah berikutnya yang bisa dilakukan user.
3. **Empty state memberi arah**: Dilarang hanya menulis `"Tidak ada data"`. Beri konteks singkat dan saran aksi (misal ubah filter, kata kunci, atau periode).
4. **Tombol konfirmasi spesifik**: Dilarang memakai tombol `"OK"` di dialog hapus/aksi destruktif. Gunakan label yang jelas (misal `"Hapus"`, `"Kirim"`, `"Batal"`).
5. **Aturan kata sandi tampil sejak awal**: Tampilkan syarat kata sandi sebagai helper teks di bawah input sebelum user submit, bukan baru muncul setelah validasi gagal.
6. **Ikon mudah disentuh & berlabel**: Hindari ikon kecil, rapat, tanpa label. Pastikan area tap nyaman (`>= 36px`), jarak cukup, dan sertakan label teks atau `title`/`aria-label`.
7. **Loading memakai skeleton inline yang sesuai**: Hindari layar kosong dan spinner penuh. Gunakan skeleton inline yang sesuai jenis halaman dan batasi hanya untuk pemuatan data besar.
8. **Dilarang menulis teks slop/bertele-tele di UI**: Semua judul, pesan, dan empty state wajib singkat, langsung ke inti, tanpa pengulangan kata, dan tanpa kalimat klise.
