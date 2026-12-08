<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan {{ ($mode ?? 'mobile') === 'filament' ? 'Admin / Web (Filament)' : 'Pegawai (Mobile)' }} — SAKTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    @php $isFilament = ($mode ?? 'mobile') === 'filament'; @endphp

    <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/geopark-silokek.png') }}" alt="SAKTI" class="w-8 h-8 rounded-full object-cover ring-2 ring-sky-500/20">
                <div>
                    <h1 class="text-sm sm:text-base font-extrabold text-slate-900 leading-tight">
                        Panduan Pengguna SAKTI — {{ $isFilament ? 'Web / Filament' : 'Mobile' }}
                    </h1>
                    <p class="text-[11px] text-slate-500">Sistem Administrasi Kinerja Terintegrasi</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('panduan') }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition {{ ! $isFilament ? 'bg-sky-600 border-sky-600 text-white' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Mobile
                </a>
                <a href="{{ route('panduan.filament') }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition {{ $isFilament ? 'bg-sky-600 border-sky-600 text-white' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Filament (Web)
                </a>
                <a href="{{ $isFilament ? url('/admin/login') : route('mobile.login') }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                    Halaman Login
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-6 space-y-6">
        @php
            $steps = $isFilament ? [
                [
                    'id' => 'login',
                    'no' => '1',
                    'title' => 'Login ke Panel Web (Filament)',
                    'badge' => 'Langkah Awal',
                    'img' => 'images/panduan/filament-login.jpg',
                    'points' => [
                        'Buka halaman login web SAKTI (/admin/login).',
                        'Masukkan Alamat email dan Kata sandi Anda, lalu tekan Masuk.',
                        'Anda juga dapat menggunakan tombol Masuk dengan Google jika akun Google sudah terhubung.',
                    ],
                ],
                [
                    'id' => 'kelola-lhk',
                    'no' => '2',
                    'title' => 'Kelola Laporan LHK & Bank Aktivitas',
                    'badge' => 'LHK',
                    'img' => 'images/panduan/filament-lhk.png',
                    'points' => [
                        'Buka menu LHK → Bank Aktivitas untuk melihat atau menambah daftar aktivitas sesuai jabatan/bidang.',
                        'Gunakan tab filter Umum, Sub Kegiatan, dan Tim Kreatif untuk memilah aktivitas.',
                        'Buka menu Laporan LHK untuk memantau atau memverifikasi LHK pegawai.',
                    ],
                ],
                [
                    'id' => 'kelola-izin',
                    'no' => '3',
                    'title' => 'Kelola Pengajuan Izin & Cuti',
                    'badge' => 'Kepegawaian',
                    'img' => 'images/panduan/filament-izin.png',
                    'points' => [
                        'Buka menu Pengajuan Izin untuk melihat daftar seluruh pengambil izin dan cuti.',
                        'Atasan atau admin dapat memverifikasi pengajuan sesuai kewenangan.',
                    ],
                ],
                [
                    'id' => 'log-absen',
                    'no' => '4',
                    'title' => 'Cek Log Aktivitas & Kendala Absen',
                    'badge' => 'Monitoring',
                    'img' => 'images/panduan/filament-log.png',
                    'points' => [
                        'Buka menu Log Aktivitas dan filter modul Presensi (event gagal_absen).',
                        'Admin dapat melihat pegawai yang gagal absen beserta alasan error dan titik koordinatnya.',
                    ],
                ],
                [
                    'id' => 'role-akses',
                    'no' => '5',
                    'title' => 'Memahami Role Akses & Tugas Tambahan',
                    'badge' => 'Hak Akses',
                    'img' => 'images/panduan/filament-role.png',
                    'points' => [
                        'Role Akses Utama cukup diisi sesuai level struktural/sistem: super_admin, admin, pa (Kepala Dinas), atau pegawai (untuk JF & Staf).',
                        'Tugas Tambahan seperti PPTK, PPK, Bendahara, Ajudan, atau Tim Kreatif diatur melalui atribut tugas tambahan (anggaran_role / jabatan_tim_kreatif) agar hak akses tetap aman dan tidak membingungkan.',
                    ],
                ],
            ] : [
                [
                    'id' => 'login',
                    'no' => '1',
                    'title' => 'Login ke Aplikasi SAKTI Mobile',
                    'badge' => 'Langkah Awal',
                    'img' => 'images/panduan/mobile-login.jpg',
                    'points' => [
                        'Buka aplikasi SAKTI Mobile melalui browser HP (/mobile/login).',
                        'Tekan tombol Login, lalu masukkan Email/Username dan Kata Sandi Anda.',
                        'Centang "Ingat email & kata sandi" agar akun tersimpan di riwayat input email dan mudah dipilih saat login berikutnya.',
                        'Setelah masuk, Anda juga dapat mengaktifkan login sidik jari jika perangkat mendukung.',
                    ],
                ],
                [
                    'id' => 'masalah-login',
                    'no' => '2',
                    'title' => 'Mengatasi Masalah Login',
                    'badge' => 'Troubleshooting',
                    'img' => 'images/panduan/mobile-login.jpg',
                    'points' => [
                        'Lupa Password: Hubungi Admin Kepegawaian untuk reset password, lalu segera ganti melalui menu Profil → Ganti Password.',
                        'Peringatan 1 Akun 1 Device: Setiap akun hanya bisa aktif di 1 perangkat. Jika ganti HP/browser, minta Admin mereset ikatan perangkat (device binding).',
                        'Izin GPS / Notifikasi Ditolak: Pastikan izin Lokasi (Precise Location) diizinkan pada pengaturan browser HP Anda.',
                    ],
                ],
                [
                    'id' => 'beranda',
                    'no' => '3',
                    'title' => 'Beranda & Akses Fitur Utama',
                    'badge' => 'Dashboard',
                    'img' => 'images/panduan/02-beranda.png',
                    'points' => [
                        'Di Beranda tampil ringkasan jam datang/pulang hari ini, riwayat absen 7 hari terakhir, serta shortcut menu utama.',
                        'Gunakan navigasi bawah: Beranda, Riwayat, tombol tengah Logo Geopark (Presensi), Persetujuan/LHK, dan Profil.',
                        'Untuk level Kadis, Kabid, Sekretaris, dan Admin tersedia tab "Semua Pegawai" pada Riwayat Absen.',
                    ],
                ],
                [
                    'id' => 'absen',
                    'no' => '4',
                    'title' => 'Pengambilan Absen (Datang & Pulang)',
                    'badge' => 'Presensi GPS',
                    'img' => 'images/panduan/03-absen.png',
                    'points' => [
                        'Aktifkan GPS dan izinkan Lokasi Tepat (Precise Location) pada browser HP.',
                        'Ketuk tombol tengah Logo Geopark untuk membuka halaman Presensi.',
                        'Pastikan pin biru berada di dalam lingkaran hijau (Dalam Radius Kantor • Siap Presensi).',
                        'Jika posisi masih di luar radius, tombol Perbarui GPS! akan berkedip oranye — tekan untuk memperbarui titik GPS.',
                        'Tekan Tap Absen Datang saat masuk kerja, dan Tap Absen Pulang saat jam pulang telah dibuka.',
                    ],
                ],
                [
                    'id' => 'izin',
                    'no' => '5',
                    'title' => 'Pengajuan Izin & Cuti',
                    'badge' => 'Izin / Cuti',
                    'img' => 'images/panduan/04-izin-cuti.png',
                    'points' => [
                        'Buka menu Izin & Cuti, lalu tekan Ajukan Izin / Cuti.',
                        'Pilih jenis izin atau cuti yang sesuai (sisa cuti tahunan tampil otomatis).',
                        'Pilih tanggal satuan/tidak berurut pada kolom Pilih Tanggal Cuti / Izin, atau isi rentang Tanggal Mulai & Tanggal Selesai.',
                        'Gunakan tab Daftar Izin untuk melihat daftar pegawai yang sedang mengambil izin/cuti (read-only).',
                    ],
                ],
                [
                    'id' => 'lhk',
                    'no' => '6',
                    'title' => 'Laporan Harian Kinerja (LHK)',
                    'badge' => 'Kinerja Harian',
                    'img' => 'images/panduan/05-lhk.png',
                    'points' => [
                        'Buka menu LHK lalu tekan Buat LHK.',
                        'Pilih tanggal kerja, tambahkan aktivitas dari Bank Aktivitas beserta jam mulai, jam selesai, dan hasil pekerjaan.',
                        'Unggah foto bukti kegiatan jika diperlukan, lalu simpan.',
                    ],
                ],
                [
                    'id' => 'profil',
                    'no' => '7',
                    'title' => 'Profil & Ganti Password',
                    'badge' => 'Pengaturan',
                    'img' => 'images/panduan/07-profil.png',
                    'points' => [
                        'Buka menu Profil di pojok kanan bawah untuk memeriksa data kepegawaian.',
                        'Gunakan tombol Ganti Password (cukup masukkan Password Baru minimal 6 karakter dan konfirmasi) untuk memperbarui kata sandi Anda.',
                    ],
                ],
            ];
        @endphp

        @foreach ($steps as $step)
            <section id="{{ $step['id'] }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs scroll-mt-20">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full bg-sky-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                            {{ $step['no'] }}
                        </span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">{{ $step['title'] }}</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold border border-sky-200/70">
                        {{ $step['badge'] }}
                    </span>
                </div>

                <div class="grid md:grid-cols-2 gap-4 items-start">
                    <ol class="space-y-2 text-sm text-slate-700 list-decimal list-inside leading-relaxed">
                        @foreach ($step['points'] as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ol>

                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-2 overflow-hidden">
                        @if (file_exists(public_path($step['img'])))
                            <img src="{{ asset($step['img']) }}" alt="{{ $step['title'] }}" class="w-full rounded-lg object-contain max-h-80 mx-auto">
                        @else
                            <div class="h-44 flex flex-col items-center justify-center text-center px-4 text-slate-400">
                                <span class="text-xs font-bold text-slate-500">Slot Screenshot: {{ $step['title'] }}</span>
                                <span class="text-[11px] font-mono mt-1">public/{{ $step['img'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </main>
</body>
</html>
