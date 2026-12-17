---
name: sakti-workflow
description: Standar wajib pengembangan SAKTI (AGENTS.md, Filament 4/5, Livewire 3/4, Tailwind v4, antislop, ryux, filament-pro), verifikasi php -l dan php artisan optimize:clear, serta commit & git push otomatis.
---

# SAKTI Development Workflow

Setiap kali mengerjakan perubahan kode di proyek SAKTI, wajib ikuti urutan berikut:

1. **Patuhi `AGENTS.md`**:
   - Stack: PHP 8.3+, Laravel 12/13, Filament 4.x/5.x, Livewire 3/4, Tailwind CSS v4.
   - Tulis kode bersih sesuai best practice: DRY, fungsi ringkas satu tanggung jawab, *early return*, hindari N+1 query, tanpa komentar generik/AI-slop, tanpa mengarang API/method/kolom, dan tanpa *over-engineering* (`antislop`, `antislop-code`, `antislop-human`).
   - UI/UX & Mobile (`ryux`, `better-ui`, `mobile-design`, `filament-pro`, `livewire-development`, `tailwind-patterns`): gunakan komponen native Filament 4/5 (`Filament\Schemas\Components\*` untuk layout, `Filament\Forms\Components\*` untuk input), utility Tailwind CSS v4, dan wajib pakai komponen *reusable* (`<x-mobile.rhoe-modal>`) untuk seluruh modal agar DRY, ringan, dan profesional.
   - Sinkronisasi lintas platform: jika perubahan di SAKTI Web memengaruhi SAKTI Flutter (`c:\laragon\www\sakti_mobile`) atau Capacitor, langsung kerjakan sekalian.

2. **Verifikasi Wajib**:
   - Jalankan `php -l <file>` pada file PHP yang diubah/dibuat.
   - Jalankan `php artisan optimize:clear`.

3. **Git Commit & Push**:
   - Cek status git (`git status`) dan commit yang belum ter-push (`git log origin/main..HEAD`).
   - Stage, commit, dan jalankan `git push`.

4. **Format Jawaban Ringkas**:
   - **Ringkasan Poin Perubahan**
   - **File yang Diubah**
   - **Command** (`php -l`, `php artisan optimize:clear`, dll.)
   - **Git Commit & Push** dalam blok kode `bash` yang siap di-copy.

---

## Acuan Role, Tugas Tambahan & Privacy (*Least-Privilege*)

1. **Pemisahan Peran (Single Source of Truth)**:
   - **Role Spatie (Hak Akses Sistem & `/admin`)**: `super_admin`, `admin`, `admin_kepegawaian`, `pengelola_absensi`, `pengelola_aset`, `ajudan`, `pembantu_bendahara`, `operator_keuangan_bidang`, `pa`, `ppk`, `pptk`, `bendahara`, `kabid`, `pegawai`.
   - **Tugas Tambahan (`TugasTambahanPage`)**: tempat terpusat mengatur `pengelola_absensi`, `pengelola_aset`, `ajudan`, `admin_kepegawaian`, `pembantu_bendahara`, `operator_keuangan_bidang`, serta `anggaran_role` (`PA`, `PPK`, `PPTK`, `BENDAHARA`).
   - **`JabatanTimKreatif` (`jabatan_tim_kreatif`)**: khusus untuk posisi SK & Surat Tugas Tim Kreatif, bukan untuk mengatur hak akses sistem.
2. **Aturan Privacy / *Least-Privilege***:
   - **`pengelola_absensi`**: hanya akses modul absensi, jadwal kerja, hari libur, izin/cuti, dan lihat user.
   - **`pengelola_aset`**: hanya akses modul BMD/Aset (`MasterBarang`, `StokBarang`, `BukuInventaris`, `BeritaAcaraBmd`, `MasterToko`).
   - **`ajudan`**: hanya akses `AgendaKegiatan` dan lihat `AbsensiHarian` (plus Absen Cepat Kepala Dinas).
   - **`admin_kepegawaian`**: hanya modul kepegawaian, pegawai, bidang/jabatan, surat tugas, izin/cuti, dan absensi.
   - **`pembantu_bendahara` & `operator_keuangan_bidang`**: hanya modul SPJ & master anggaran.
   - Setiap perubahan role/permission wajib memanggil `app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions()`.
3. **Akses Login**:
   - Pegawai umum (`role: pegawai`) masuk melalui `/mobile/login`, sedangkan `/admin/login` hanya untuk role yang diizinkan di `User::canAccessPanel()`.

---

## Acuan Teknis Penting Lainnya

1. **Absensi & Lokasi**:
   - Toleransi keterlambatan wajib membaca `JadwalKerja::toleransi_terlambat_menit` (default `2` menit) baik di `AttendancePunchService` maupun tampilan mobile.
   - Validasi radius GPS frontend (`absensi.blade.php`) dan backend (`AttendancePunchService`) harus menghitung **Kantor Utama + seluruh `LokasiAbsen::allowedForUser()`**.
2. **Alur Cuti Resmi (BKN 24/2017 & 7/2022)**:
   - Terpusat di `CutiWorkflowService`: bedakan aturan PNS vs PPPK, wajib 2 tahap (**Pertimbangan Atasan Langsung** → **Keputusan Final PyBMC/Kadis**), dan saldo hanya berkurang setelah disetujui final oleh PyBMC.
3. **Alur SPJ & Arsip TTD Kadis (`PengajuanSpjsTable`, `SpjWorkflowService`)**:
   - Persetujuan di sistem hanya sampai **Kabid / PPTK** pada Surat Pesanan (`diajukan` → `menunggu_realisasi`). **PPTK** & **PPK** memeriksa berkas (`Periksa Berkas`), lalu dari PPK status menjadi `siap_ttd_kadis`.
   - Pembuat SPJ mengunggah scan SPJ bertanda tangan Kadis (`file_spj_ttd`) lewat aksi **Upload TTD Kadis & Kirim Bendahara** agar status diteruskan ke `menunggu_verifikasi_bendahara`, lalu **Bendahara** memeriksa seluruh dokumen yang diunggah sebelum menyelesaikan SPJ (`dicairkan`), tanpa mengunci pengajuan SPJ baru.
4. **Asset Vite, Keamanan & Deploy**:
   - Cek keberadaan fisik file `.css`/`.js` di `public/build/manifest.json` sebelum `@vite(...)` di `mobile.blade.php` agar UI tetap rapi jika build belum tersalin.
   - Auto-deploy berjalan tunggal via `.github/workflows/main.yml` (`scp public/build` + SSH `git fetch && git reset --hard origin/main && php artisan migrate --force && php artisan optimize:clear`). Jangan mengaktifkan dua workflow `push: [main]` sekaligus.
   - Jangan pernah mengeksekusi `.php` dari folder upload/build (`public/.htaccess`) dan pastikan `*.sql` + `.env*` selalu di `.gitignore`.
