<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pengaturan->nama_aplikasi ?? 'SAKTI' }} — Portal Layanan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <!-- Top Navbar -->
    <header class="sticky top-0 z-30 bg-white/95 border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/geopark-silokek.png') }}" alt="Logo" width="36" height="36"
                    class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                <div class="min-w-0">
                    <div class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900 truncate">
                        {{ $pengaturan->nama_aplikasi ?? 'SAKTI PARPORA' }}
                    </div>
                    <div class="text-[11px] text-slate-500 truncate">
                        {{ $pengaturan->nama_dinas ?? 'Dinas Pariwisata, Pemuda dan Olahraga Kab. Sijunjung' }}
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('panduan') }}"
                    class="px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
                    Panduan
                </a>
                <a href="{{ route('mobile.login') }}"
                    class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                    Masuk Mobile
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-8">
        <!-- Hero Card -->
        <section class="rounded-2xl bg-white border border-slate-200 p-6 sm:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-bold">
                    Portal Layanan Terintegrasi
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                    {{ $pengaturan->sub_nama ?? 'Sistem Administrasi Kinerja Terintegrasi' }}
                </h1>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Akses cepat layanan presensi pegawai, Laporan Harian Kinerja (LHK), pengajuan izin/cuti, serta administrasi dinas dalam satu pintu.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2.5 shrink-0">
                <a href="{{ route('mobile.absensi') }}"
                    class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs sm:text-sm font-bold text-center transition">
                    Presensi Mobile
                </a>
                <a href="{{ url('/admin') }}"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold text-center transition">
                    Panel Admin (Web)
                </a>
            </div>
        </section>

        <!-- Layanan Utama Grid (1 col Android, 2 col Tablet, 3 col PC) -->
        <section class="space-y-4">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Layanan Utama</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <a href="{{ route('mobile.absensi') }}"
                    class="group rounded-xl bg-white border border-slate-200 hover:border-slate-300 p-5 transition flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="text-sm font-bold text-slate-900 group-hover:text-sky-600 transition">Presensi Kehadiran</div>
                        <p class="text-xs text-slate-500 leading-relaxed">Absensi datang dan pulang berbasis GPS serta dukungan mode offline.</p>
                    </div>
                    <span class="text-xs font-semibold text-sky-600">Buka Presensi &rarr;</span>
                </a>

                <a href="{{ route('mobile.lhk.index') }}"
                    class="group rounded-xl bg-white border border-slate-200 hover:border-slate-300 p-5 transition flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="text-sm font-bold text-slate-900 group-hover:text-sky-600 transition">Laporan Harian Kinerja (LHK)</div>
                        <p class="text-xs text-slate-500 leading-relaxed">Catat aktivitas harian dari Bank Aktivitas dan pantau verifikasi atasan.</p>
                    </div>
                    <span class="text-xs font-semibold text-sky-600">Buka LHK &rarr;</span>
                </a>

                <a href="{{ route('mobile.izin.index') }}"
                    class="group rounded-xl bg-white border border-slate-200 hover:border-slate-300 p-5 transition flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="text-sm font-bold text-slate-900 group-hover:text-sky-600 transition">Izin &amp; Cuti Pegawai</div>
                        <p class="text-xs text-slate-500 leading-relaxed">Ajukan cuti atau izin dengan pilihan tanggal fleksibel dan pantau sisa cuti.</p>
                    </div>
                    <span class="text-xs font-semibold text-sky-600">Buka Izin &amp; Cuti &rarr;</span>
                </a>

                @foreach ($portalLinks ?? [] as $link)
                    <a href="{{ $link->url }}" target="_blank" rel="noopener"
                        class="group rounded-xl bg-white border border-slate-200 hover:border-slate-300 p-5 transition flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-sky-600 transition">{{ $link->nama }}</div>
                            @if (! empty($link->deskripsi))
                                <p class="text-xs text-slate-500 leading-relaxed">{{ $link->deskripsi }}</p>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-sky-600">Kunjungi &rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} {{ $pengaturan->nama_aplikasi ?? 'SAKTI' }} — Kab. Sijunjung</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('panduan') }}" class="hover:text-slate-800">Panduan Mobile</a>
                <a href="{{ route('panduan.filament') }}" class="hover:text-slate-800">Panduan Admin</a>
            </div>
        </div>
    </footer>
</body>
</html>
