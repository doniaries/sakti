<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Pengguna — SAKTI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 py-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/geopark-silokek.png') }}" alt="SAKTI" class="w-8 h-8 rounded-full object-cover ring-2 ring-sky-500/20">
                <div>
                    <h1 class="text-sm sm:text-base font-extrabold text-slate-900 leading-tight">Panduan Pengguna SAKTI</h1>
                    <p class="text-[11px] text-slate-500">Sistem Administrasi Kinerja Terintegrasi</p>
                </div>
            </div>
            <a href="{{ url('/') }}" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition">
                Buka Aplikasi
            </a>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-6 space-y-6">
        <!-- Daftar Isi -->
        <nav class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">Urutan Panduan</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs font-semibold">
                <a href="#login" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-700 border border-slate-200/70 transition">1. Login</a>
                <a href="#beranda" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-700 border border-slate-200/70 transition">2. Beranda</a>
                <a href="#absen" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-700 border border-slate-200/70 transition">3. Ambil Absen</a>
                <a href="#izin" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-700 border border-slate-200/70 transition">4. Izin &amp; Cuti</a>
                <a href="#lhk" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-700 border border-slate-200/70 transition">5. Laporan LHK</a>
                <a href="#surat-tugas" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-700 border border-slate-200/70 transition">6. Surat Tugas</a>
                <a href="#profil" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-700 border border-slate-200/70 transition">7. Profil &amp; Akun</a>
            </div>
        </nav>

        @php
            $steps = [
                [
                    'id' => 'login',
                    'no' => '1',
                    'title' => 'Login ke Aplikasi SAKTI',
                    'badge' => 'Langkah Awal',
                    'img' => 'images/panduan/01-login.png',
                    'points' => [
                        'Buka aplikasi SAKTI melalui browser HP atau komputer.',
                        'Masukkan NIP (atau Email) dan Password Anda.',
                        'Tekan tombol Masuk. Jika lupa password, hubungi Admin Kepegawaian untuk reset.',
                    ],
                ],
                [
                    'id' => 'beranda',
                    'no' => '2',
                    'title' => 'Beranda & Navigasi Utama',
                    'badge' => 'Dashboard',
                    'img' => 'images/panduan/02-beranda.png',
                    'points' => [
                        'Di halaman Beranda terlihat status absen hari ini (jam datang & jam pulang) serta ringkasan kinerja.',
                        'Gunakan menu bawah: Beranda, Riwayat, tombol tengah Logo Geopark (Presensi), Persetujuan/LHK, dan Profil.',
                    ],
                ],
                [
                    'id' => 'absen',
                    'no' => '3',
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
                    'no' => '4',
                    'title' => 'Pengajuan Izin & Cuti',
                    'badge' => 'Izin / Cuti',
                    'img' => 'images/panduan/04-izin-cuti.png',
                    'points' => [
                        'Buka menu Izin & Cuti, lalu tekan Ajukan Izin / Cuti.',
                        'Pilih jenis izin atau cuti yang sesuai (sisa cuti tahunan tampil otomatis).',
                        'Pilih tanggal satuan/tidak berurut pada kolom Pilih Tanggal Cuti / Izin, atau isi rentang Tanggal Mulai & Tanggal Selesai.',
                        'Isi alasan dan unggah lampiran (jika ada), lalu tekan Kirim Pengajuan.',
                        'Gunakan tab Daftar Izin untuk melihat daftar pegawai yang sedang mengambil izin/cuti.',
                    ],
                ],
                [
                    'id' => 'lhk',
                    'no' => '5',
                    'title' => 'Laporan Harian Kinerja (LHK)',
                    'badge' => 'Kinerja Harian',
                    'img' => 'images/panduan/05-lhk.png',
                    'points' => [
                        'Buka menu LHK lalu tekan Buat LHK.',
                        'Pilih tanggal kerja, lalu tambahkan aktivitas dari Bank Aktivitas beserta jam mulai, jam selesai, dan hasil pekerjaan.',
                        'Unggah foto bukti kegiatan jika diperlukan, lalu simpan.',
                    ],
                ],
                [
                    'id' => 'surat-tugas',
                    'no' => '6',
                    'title' => 'Surat Tugas & Kegiatan',
                    'badge' => 'Penugasan',
                    'img' => 'images/panduan/06-surat-tugas.png',
                    'points' => [
                        'Buka menu Surat Tugas untuk melihat daftar penugasan yang melibatkan Anda.',
                        'Lakukan Konfirmasi Kehadiran dan unggah Laporan Kegiatan setelah tugas selesai.',
                    ],
                ],
                [
                    'id' => 'profil',
                    'no' => '7',
                    'title' => 'Profil & Keamanan Akun',
                    'badge' => 'Pengaturan',
                    'img' => 'images/panduan/07-profil.png',
                    'points' => [
                        'Buka menu Profil di pojok kanan bawah untuk memeriksa data kepegawaian.',
                        'Segera ganti password default Anda melalui menu Ubah Password demi keamanan akun.',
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
                            <img src="{{ asset($step['img']) }}" alt="{{ $step['title'] }}" class="w-full rounded-lg object-contain max-h-72 mx-auto">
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
