<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Artisan::command('cuti:carry-over', function () {
    \App\Models\User::query()->chunkById(100, function ($users) {
        foreach ($users as $user) {
            $sisaTahunLalu = min(6, max(0, (int) ($user->sisa_cuti ?? 0)));
            $user->update(['sisa_cuti' => 12 + $sisaTahunLalu]);
        }
    });
    $this->info('Carry-over sisa cuti tahunan (maks 6 hari + 12 hari baru) selesai.');
})->purpose('Hitung sisa cuti tahunan ASN ke tahun berikutnya (maks 6 hari terbawa, total maks 18 hari)');

\Illuminate\Support\Facades\Schedule::command('cuti:carry-over')->yearlyOn(1, 1, '00:05');

\Illuminate\Support\Facades\Artisan::command('simulasi:cleanup', function () {
    $deletedAbsensi = \Illuminate\Support\Facades\DB::table('absensi_harian')
        ->where('keterangan', 'Simulasi 6 Bulan')
        ->delete();
    $deletedIzin = \Illuminate\Support\Facades\DB::table('pengajuan_izins')
        ->where('alasan', 'Simulasi 6 Bulan - Keperluan Pribadi')
        ->delete();
    $this->info("Cleanup selesai: {$deletedAbsensi} absensi_harian & {$deletedIzin} pengajuan_izin dihapus.");
})->purpose('Hapus seluruh data simulasi 6 bulan dengan aman');

\Illuminate\Support\Facades\Artisan::command('presensi:pengingat {jenis=masuk}', function (string $jenis) {
    \App\Services\PushNotificationService::deleteOldPresensiReminders();

    $notifKey = $jenis === 'pulang' ? 'presensi_pulang' : 'presensi_masuk';
    if (! \App\Models\PengaturanAplikasi::isNotifikasiAktif($notifKey)) {
        $this->info("Notifikasi {$notifKey} dinonaktifkan di Pengaturan Notifikasi.");
        return;
    }

    $now = now('Asia/Jakarta');
    $today = $now->toDateString();

    if ($now->isWeekend() || \App\Models\HariLibur::whereDate('tanggal', $today)->exists()) {
        $this->info('Di luar hari kerja / hari libur, pengingat dilewati.');
        return;
    }

    $jam = $now->format('H:i');
    $jadwal = \App\Models\JadwalKerja::getDefault();
    $jamPulangResmi = $jadwal ? substr((string) $jadwal->getJamPulangHari($today), 0, 5) : ($now->isFriday() ? '16:30' : '16:00');

    $dalamJamKerja = $jenis === 'pulang'
        ? ($jam >= $jamPulangResmi && $jam <= '20:00')
        : ($jam >= '06:00' && $jam <= '12:00');

    if (! $dalamJamKerja) {
        $this->info("Di luar jam pengingat {$jenis} ({$jam} WIB, pulang resmi {$jamPulangResmi}), pengingat dilewati.");
        return;
    }

    $cacheKey = "presensi_pengingat_{$jenis}_{$today}";
    $notifTitle = $jenis === 'pulang' ? 'Pengingat Absen Pulang' : 'Pengingat Absen Masuk';

    $alreadySentInDb = \Illuminate\Notifications\DatabaseNotification::query()
        ->where('created_at', '>=', $now->copy()->startOfDay()->utc())
        ->where('data', 'like', "%{$notifTitle}%")
        ->exists();

    if ($alreadySentInDb || ! \Illuminate\Support\Facades\Cache::add($cacheKey, true, $now->copy()->endOfDay())) {
        $this->info("Pengingat {$jenis} hari ini sudah dikirim sebelumnya.");
        return;
    }

    $sudahAbsenIds = \App\Models\AbsensiHarian::whereDate('tanggal', $today)
        ->when($jenis === 'masuk', fn ($q) => $q->whereNotNull('jam_masuk'))
        ->when($jenis === 'pulang', fn ($q) => $q->whereNotNull('jam_pulang'))
        ->pluck('user_id');

    $sedangIzinIds = \App\Models\PengajuanIzin::where('status', 'disetujui')
        ->whereDate('tanggal_mulai', '<=', $today)
        ->whereDate('tanggal_selesai', '>=', $today)
        ->pluck('user_id');

    $targets = \App\Models\User::query()
        ->where('aktif', true)
        ->when($jenis === 'pulang', function ($q) use ($today) {
            $masukIds = \App\Models\AbsensiHarian::whereDate('tanggal', $today)
                ->whereNotNull('jam_masuk')
                ->pluck('user_id');
            $q->whereIn('id', $masukIds);
        })
        ->whereNotIn('id', $sudahAbsenIds->merge($sedangIzinIds)->unique())
        ->get();

    if ($targets->isEmpty()) {
        $this->info('Semua pegawai sudah presensi.');
        return;
    }

    $title = $jenis === 'pulang' ? 'Pengingat Absen Pulang' : 'Pengingat Absen Masuk';
    $body = $jenis === 'pulang'
        ? "Sudah memasuki jam pulang ({$jamPulangResmi} WIB). Silakan lakukan presensi pulang sebelum meninggalkan kantor."
        : 'Selamat pagi! Silakan lakukan presensi masuk hari ini.';

    \App\Services\PushNotificationService::sendToUsers($targets, $title, $body, ['url' => route('mobile.absensi')], 'info');
    $this->info("Pengingat {$jenis} dikirim ke {$targets->count()} pegawai.");
})->purpose('Kirim pengingat presensi masuk/pulang ke pegawai yang belum absen');

\Illuminate\Support\Facades\Schedule::command('presensi:pengingat masuk')->weekdays()->at('07:15')->timezone('Asia/Jakarta')->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('presensi:pengingat pulang')->weekdays()->everyFiveMinutes()->timezone('Asia/Jakarta')->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::call(fn () => \App\Services\PushNotificationService::deleteOldPresensiReminders())->dailyAt('00:15')->timezone('Asia/Jakarta');

\Illuminate\Support\Facades\Artisan::command('wfh:pengingat', function () {
    if (! \App\Models\PengaturanAplikasi::isNotifikasiAktif('wfh_pengingat')) {
        $this->info('Notifikasi wfh_pengingat dinonaktifkan di Pengaturan Notifikasi.');
        return;
    }

    $now = now('Asia/Jakarta');
    $today = $now->toDateString();

    if (! $now->isFriday() || \App\Models\HariLibur::whereDate('tanggal', $today)->exists()) {
        $this->info('Bukan hari Jumat kerja, pengingat WFH dilewati.');
        return;
    }

    if (! \Illuminate\Support\Facades\Cache::add("wfh_pengingat_{$today}", true, $now->copy()->endOfDay())) {
        $this->info('Pengingat WFH hari ini sudah dikirim.');
        return;
    }

    $targets = \App\Models\User::query()
        ->bukanSuperAdmin()
        ->where('aktif', true)
        ->with(['jabatan:id,nama', 'roles:id,name'])
        ->get()
        ->filter(fn (\App\Models\User $u): bool => $u->isWfhHariIni($now))
        ->values();

    if ($targets->isEmpty()) {
        $this->info('Tidak ada pegawai WFH hari ini.');
        return;
    }

    \App\Services\PushNotificationService::sendToUsers(
        $targets,
        'Jadwal WFH Hari Ini',
        'Hari ini Anda dijadwalkan WFH (Work From Home). Anda dapat melakukan presensi dari mana saja.',
        ['url' => route('mobile.absensi')],
        'info'
    );

    $this->info("Pengingat WFH dikirim ke {$targets->count()} pegawai.");
})->purpose('Kirim notifikasi mobile ke pegawai yang dijadwalkan WFH hari ini');

// Jadwal WFH otomatis dinonaktifkan sementara: pengajuan dan proses WFH dilakukan manual.
// \Illuminate\Support\Facades\Schedule::command('wfh:pengingat')->fridays()->at('06:45')->timezone('Asia/Jakarta');
// \Illuminate\Support\Facades\Schedule::call(function () { ... })->thursdays()->at('15:00')->timezone('Asia/Jakarta');

\Illuminate\Support\Facades\Artisan::command('agenda:pengingat', function () {
    if (! \App\Models\PengaturanAplikasi::isNotifikasiAktif('agenda_pengingat')) {
        $this->info('Notifikasi agenda_pengingat dinonaktifkan di Pengaturan Notifikasi.');
        return;
    }

    $now = now('Asia/Jakarta');
    $windowEnd = $now->copy()->addMinutes(30);

    $agendas = \App\Models\AgendaKegiatan::query()
        ->whereNull('reminder_sent_at')
        ->whereDate('tanggal', '>=', $now->toDateString())
        ->whereDate('tanggal', '<=', $windowEnd->toDateString())
        ->with(['disposisis.user' => fn ($q) => $q->where('aktif', true)])
        ->get();

    $sentCount = 0;

    foreach ($agendas as $agenda) {
        $jamMulai = substr((string) $agenda->jam_mulai, 0, 5);
        $startAt = \Illuminate\Support\Carbon::parse(
            $agenda->tanggal->toDateString() . ' ' . $jamMulai,
            'Asia/Jakarta'
        );

        if ($startAt->lt($now) || $startAt->gt($windowEnd)) {
            continue;
        }

        $recipients = $agenda->disposisis
            ->pluck('user')
            ->filter()
            ->unique('id')
            ->values();

        if ($recipients->isNotEmpty()) {
            \App\Services\PushNotificationService::sendToUsers(
                $recipients,
                'Pengingat Agenda (30 Menit Lagi)',
                "{$agenda->judul} pukul {$jamMulai} WIB di {$agenda->tempat}",
                ['url' => route('mobile.agenda')],
                'warning'
            );
            $sentCount++;
        }

        $agenda->update(['reminder_sent_at' => now()]);
    }

    $this->info("Pengingat agenda terkirim untuk {$sentCount} kegiatan.");
})->purpose('Kirim pengingat agenda 30 menit sebelum acara dimulai');

\Illuminate\Support\Facades\Schedule::command('agenda:pengingat')->everyMinute()->timezone('Asia/Jakarta')->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('surat-tugas:pengingat', function () {
    $now = \Illuminate\Support\Carbon::now('Asia/Jakarta');
    $windowEnd = $now->copy()->addMinutes(60);

    $suratTugasList = \App\Models\SuratTugas::query()
        ->where('status', 'terbit')
        ->whereNotNull('jam_acara')
        ->whereDate('tanggal_mulai', '>=', $now->toDateString())
        ->whereDate('tanggal_mulai', '<=', $windowEnd->toDateString())
        ->with(['pegawais' => fn ($q) => $q->where('aktif', true), 'creator', 'penandatangan'])
        ->get();

    $sentCount = 0;

    foreach ($suratTugasList as $st) {
        $jamAcara = substr((string) $st->jam_acara, 0, 5);
        if (! preg_match('/^\d{2}:\d{2}$/', $jamAcara)) {
            continue;
        }

        $startAt = \Illuminate\Support\Carbon::parse(
            $st->tanggal_mulai->toDateString() . ' ' . $jamAcara,
            'Asia/Jakarta'
        );

        if ($startAt->lt($now) || $startAt->gt($windowEnd)) {
            continue;
        }

        if (! \Illuminate\Support\Facades\Cache::add("st_reminder_{$st->id}", true, now()->addHours(12))) {
            continue;
        }

        $recipients = collect([$st->creator, $st->penandatangan])
            ->merge($st->pegawais)
            ->filter()
            ->unique('id')
            ->values();

        if ($recipients->isNotEmpty()) {
            \App\Services\PushNotificationService::sendToUsers(
                $recipients,
                'Pengingat Surat Tugas (1 Jam Lagi)',
                "{$st->nama_kegiatan} pukul {$jamAcara} WIB di " . ($st->lokasi ?: 'Lokasi kegiatan'),
                ['url' => route('mobile.surat-tugas.index', ['surat_tugas_id' => $st->id])],
                'warning'
            );
            $sentCount++;
        }
    }

    $this->info("Pengingat surat tugas terkirim untuk {$sentCount} kegiatan.");
})->purpose('Kirim pengingat surat tugas 1 jam sebelum acara dimulai');

\Illuminate\Support\Facades\Schedule::command('surat-tugas:pengingat')->everyMinute()->timezone('Asia/Jakarta')->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('sakti:send-scheduled-app-update')->everyMinute()->timezone('Asia/Jakarta')->withoutOverlapping();
