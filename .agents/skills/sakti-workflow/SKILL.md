---
name: sakti-workflow
description: Standar wajib pengembangan SAKTI (AGENTS.md, Filament 4/5, Livewire 3/4, Tailwind v4, antislop, ryux, filament-pro), verifikasi php -l dan php artisan optimize:clear, serta commit & git push otomatis.
---

# SAKTI Development Workflow

Setiap kali mengerjakan perubahan kode di proyek SAKTI, wajib ikuti urutan berikut:

1. **Patuhi `AGENTS.md`**:
   - Stack: PHP 8.3+, Laravel 12/13, Filament 4.x/5.x, Livewire 3/4, Tailwind CSS v4.
   - Tulis kode bersih sesuai best practice: DRY, fungsi ringkas satu tanggung jawab, *early return*, hindari N+1 query, tanpa komentar generik/AI-slop (`antislop`, `antislop-code`, `antislop-human`).
   - UI/UX & Mobile (`ryux`, `better-ui`, `mobile-design`, `filament-pro`, `livewire-development`, `tailwind-patterns`): gunakan komponen native Filament 4/5 (`Filament\Schemas\Components\*` untuk layout, `Filament\Forms\Components\*` untuk input) dan utility Tailwind CSS v4.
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
