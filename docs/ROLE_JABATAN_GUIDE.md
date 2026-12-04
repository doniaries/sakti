# Panduan Role, Jabatan, dan Pembagian Tugas SAKTI

Dokumen ini adalah pegangan resmi untuk pengembangan aplikasi SAKTI (Dinas Pariwisata, Pemuda dan Olahraga Kabupaten Sijunjung).

## Aturan Keras

1. **DILARANG refactor database.** Jangan menambah migrasi baru, rename tabel/kolom, mengubah tipe data, atau menghapus kolom.
2. Pengaturan hanya pada **penamaan nilai data** dan **logika pemakaiannya** di kode, seeder, dan fitur.

## Tiga Pilar dan Dua Penanda

- **Role** (`roles` / `model_has_roles`): hak akses & menu aplikasi.
- **Jabatan** (`users.jabatan_id` → `jabatans`): posisi organisasi dan sumber tugas (SKP, rencana aksi, LHK).
- **Bidang** (`users.bidang_id` → `bidangs`): unit kerja.
- **anggaran_role** (`users.anggaran_role`): jabatan anggaran resmi (`PA`, `PPK`, `PPTK`, `BENDAHARA`, atau `NULL`).
- **level** (`rencana_aksis.level`): tertutup hanya `kabid`, `kasubbag`, `jf`, `staf`.

Prinsip alir tugas: **tugas mengalir dari Jabatan, bukan dari Role.**

## Aturan Logika Utama

- **L1**: Satu orang satu jabatan utama (`jabatan_id`, `bidang_id`, `atasan_id`).
- **L2 & L3**: Penunjukan `anggaran_role` (`PA`, `PPK`, `PPTK`, `BENDAHARA`) dan `is_pengelola_aset` wajib sinkron dengan role pasangannya (`pa`, `ppk`, `pptk`, `bendahara`, `pengelola_aset`). Kode yang membaca jabatan anggaran wajib membaca `users.anggaran_role`.
- **L5**: `aktivitas.user_id = NULL` adalah bank aktivitas; `user_id` terisi adalah aktivitas personal.
- **L6**: Alur persetujuan mengikuti rantai `atasan_id`, bukan role.
