<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\WebPushNotification;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    /**
     * Kirim notifikasi ke tabel database Filament & Push Notification FCM (jika firebase-credentials.json tersedia).
     *
     * @param  iterable<User>  $users
     * @param  array<string, string>  $data
     */
    public static function sendToUsers(iterable $users, string $title, string $body, array $data = [], string $status = 'info', bool $ignoreSimulasi = false, ?string $notifKey = null): void
    {
        $resolvedKey = self::resolveNotifikasiKey($data, $notifKey);
        if ($resolvedKey && ! \App\Models\PengaturanAplikasi::isNotifikasiAktif($resolvedKey)) {
            return;
        }

        $recipients = collect($users)->filter(fn ($u) => $u instanceof User)->unique('id')->values();
        if (! $ignoreSimulasi && \App\Models\PengaturanAplikasi::getPengaturan()->mode_simulasi) {
            $recipients = $recipients->filter(
                fn (User $u) => $u->hasAnyRole(['super_admin', 'superadmin'])
            )->values();
        }
        if ($recipients->isEmpty()) {
            return;
        }

        $notif = Notification::make()
            ->title($title)
            ->body($body);

        match ($status) {
            'success' => $notif->success(),
            'warning' => $notif->warning(),
            'danger' => $notif->danger(),
            default => $notif->info(),
        };

        $notif->sendToDatabase($recipients);

        self::sendFcmBatch($recipients->all(), $title, $body, $data);
        self::sendWebPushBatch($recipients->all(), $title, $body, (string) ($data['url'] ?? '/mobile/dashboard'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function resolveNotifikasiKey(array $data, ?string $explicitKey = null): ?string
    {
        if (filled($explicitKey)) {
            return $explicitKey;
        }

        $type = strtolower((string) ($data['type'] ?? ''));
        $url = strtolower((string) ($data['url'] ?? ''));

        if ($type === 'presensi_masuk') {
            return 'presensi_masuk';
        }
        if ($type === 'presensi_pulang') {
            return 'presensi_pulang';
        }
        if ($type === 'wfh' || str_contains($url, 'jadwal-wfh')) {
            return 'wfh_pengingat';
        }
        if ($type === 'agenda' || str_contains($url, '/mobile/agenda')) {
            return 'agenda_pengingat';
        }
        if ($type === 'persetujuan' || str_contains($url, '/mobile/izin') || str_contains($url, '/mobile/persetujuan')) {
            return 'izin_cuti';
        }
        if ($type === 'dinas_luar' || str_contains($url, '/mobile/dinas-luar')) {
            return 'dinas_luar';
        }
        if ($type === 'surat_tugas' || str_contains($url, '/mobile/surat-tugas')) {
            return 'surat_tugas';
        }
        if (str_contains($type, 'spj') || str_contains($url, 'spj')) {
            return 'spj_keuangan';
        }
        if ($type === 'lhk' || str_contains($url, '/mobile/lhk')) {
            return 'lhk_harian';
        }

        return null;
    }

    /**
     * Kirim Push Notification FCM ke perangkat Android tanpa membuat duplikasi notifikasi database.
     */
    public static function sendFcmToUsers(iterable $users, string $title, string $body, array $data = [], ?string $notifKey = null): void
    {
        $resolvedKey = self::resolveNotifikasiKey($data, $notifKey);
        if ($resolvedKey && ! \App\Models\PengaturanAplikasi::isNotifikasiAktif($resolvedKey)) {
            return;
        }

        $recipients = collect($users)->filter(fn ($u) => $u instanceof User)->unique('id')->values();
        if (\App\Models\PengaturanAplikasi::getPengaturan()->mode_simulasi) {
            $recipients = $recipients->filter(
                fn (User $u) => $u->hasAnyRole(['super_admin', 'superadmin'])
            )->values();
        }
        if ($recipients->isEmpty()) {
            return;
        }

        self::sendFcmBatch($recipients->all(), $title, $body, $data);
    }

    /**
     * Hapus hanya notifikasi uji coba/tes dari tabel notifications tanpa menyentuh notifikasi transaksi data.
     */
    public static function deleteTestNotifications(): int
    {
        return \Illuminate\Notifications\DatabaseNotification::query()
            ->where(function ($q) {
                $q->where('data', 'like', '%Tes Notifikasi%')
                    ->orWhere('data', 'like', '%Test Notif%')
                    ->orWhere('data', 'like', '%Lengkapi Data Kepegawaian%')
                    ->orWhere('data', 'like', '%Notifikasi Web Push berhasil dikirim%')
                    ->orWhere('data', 'like', '%Notifikasi Push Android berhasil dikirim%')
                    ->orWhere('data', 'like', '%melengkapi profil kepegawaian Anda%')
                    ->orWhere('data', 'like', '%lengkapi data kepegawaian Anda%');
            })
            ->delete();
    }

    /**
     * Hapus notifikasi pengingat absen masuk/pulang dari hari-hari sebelumnya (< 00:00 WIB hari ini).
     */
    public static function deleteOldPresensiReminders(): int
    {
        return \Illuminate\Notifications\DatabaseNotification::query()
            ->where('created_at', '<', now('Asia/Jakarta')->startOfDay()->utc())
            ->where(function ($q) {
                $q->where('data', 'like', '%Pengingat Absen Masuk%')
                    ->orWhere('data', 'like', '%Pengingat Absen Pulang%');
            })
            ->delete();
    }

    /**
     * Kirim notifikasi uji coba (Web Push + FCM) khusus untuk simulasi Superadmin.
     */
    public static function sendTestNotificationToUser(User $user, string $kategori = 'umum'): string
    {
        if (! $user->hasAnyRole(['super_admin', 'superadmin'])) {
            return 'Hanya Superadmin yang dapat menjalankan tes notifikasi.';
        }

        $presets = [
            'umum' => [
                'title' => 'Tes Notifikasi SAKTI',
                'body' => 'Notifikasi berhasil dikirim pada ' . now()->format('H:i:s') . ' WIB.',
                'url' => route('mobile.dashboard'),
            ],
            'cuti' => [
                'title' => '[TES] Pengajuan Cuti / Izin',
                'body' => 'Ada pengajuan cuti/izin menunggu persetujuan Anda.',
                'url' => route('mobile.persetujuan'),
            ],
            'lhk' => [
                'title' => '[TES] Persetujuan LHK',
                'body' => 'Ada Laporan Harian Kerja (LHK) menunggu verifikasi Anda.',
                'url' => route('mobile.persetujuan'),
            ],
            'spj' => [
                'title' => '[TES] Persetujuan SPJ',
                'body' => 'Ada pengajuan SPJ menunggu pemeriksaan/persetujuan Anda.',
                'url' => route('mobile.persetujuan'),
            ],
            'surat_tugas' => [
                'title' => '[TES] Surat Tugas Baru',
                'body' => 'Anda ditugaskan dalam Surat Tugas. Silakan konfirmasi kehadiran.',
                'url' => route('mobile.surat-tugas.index'),
            ],
            'agenda' => [
                'title' => '[TES] Disposisi Agenda',
                'body' => 'Ada undangan/disposisi agenda kegiatan baru untuk Anda.',
                'url' => route('mobile.agenda'),
            ],
        ];
        $preset = $presets[$kategori] ?? $presets['umum'];

        if (! app()->isProduction()) {
            return 'Simulasi lokal [' . $preset['title'] . '] berhasil pada ' . now()->format('H:i:s') . ' WIB (Web Push/FCM eksternal dinonaktifkan di local agar tidak masuk ke perangkat online).';
        }

        $subscribers = User::where('id', $user->id)->whereHas('pushSubscriptions')->get();
        $fcmUsers = User::where('id', $user->id)->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->get();
        $totalDevices = 0;

        foreach ($subscribers as $subscriber) {
            $totalDevices += $subscriber->pushSubscriptions()->count();
            $subscriber->sendWebPush($preset['title'], $preset['body'], $preset['url']);
        }

        if ($fcmUsers->isNotEmpty()) {
            self::sendFcmBatch(
                $fcmUsers->all(),
                $preset['title'],
                $preset['body'],
                ['url' => $preset['url']]
            );
        }

        $totalFcm = $fcmUsers->count();
        $statusPush = ($subscribers->isNotEmpty() || $totalFcm > 0)
            ? "Terkirim ke {$totalDevices} perangkat Web Push & {$totalFcm} perangkat Android FCM."
            : 'Belum ada perangkat terdaftar Web Push / FCM (0 perangkat).';

        return "[{$preset['title']}] dikirim pada " . now()->format('H:i:s') . ' WIB. ' . $statusPush;
    }

    /**
     * Kirim notifikasi pembaruan APK SAKTI Mobile ke seluruh pegawai aktif (Database + FCM Android).
     */
    public static function sendAppUpdateNotification(?string $version = null): string
    {
        $changelogPath = public_path('changelog.json');
        $meta = is_file($changelogPath)
            ? (json_decode((string) file_get_contents($changelogPath), true) ?: [])
            : [];

        $latestVer = $version ?: (string) ($meta['latest_version'] ?? 'terbaru');
        $firstRelease = is_array($meta['releases'][0] ?? null) ? $meta['releases'][0] : [];
        $releaseTitle = (string) ($firstRelease['title'] ?? 'Pembaruan Aplikasi SAKTI Mobile');
        $firstChange = (string) ($firstRelease['changes'][0] ?? 'Perbaikan performa dan fitur terbaru.');

        $title = "Update SAKTI Mobile v{$latestVer}";
        $body = "{$releaseTitle}: {$firstChange} Buka aplikasi untuk memperbarui otomatis.";
        $url = route('mobile.dashboard');

        $users = User::query()
            ->where(function ($q): void {
                $q->where('aktif', true)
                    ->orWhereHas('roles', fn ($r) => $r->whereIn('name', ['super_admin', 'superadmin']));
            })
            ->get();
        if ($users->isEmpty()) {
            return 'Tidak ada pengguna aktif untuk dikirimi notifikasi.';
        }

        self::sendToUsers($users, $title, $body, ['url' => $url, 'type' => 'app_update'], 'info');

        $fcmCount = $users->filter(fn (User $u): bool => filled($u->fcm_token))->count();

        return "Notifikasi update v{$latestVer} dikirim ke {$users->count()} akun ({$fcmCount} perangkat Android FCM).";
    }

    /**
     * Kirim Push Notification via FCM HTTP v1 API tanpa library eksternal.
     *
     * @param  array<int, User>  $recipients
     * @param  array<string, string>  $data
     */
    private static function sendFcmBatch(array $recipients, string $title, string $body, array $data = []): void
    {
        $credentialsPath = storage_path('app/firebase-credentials.json');
        if (! is_file($credentialsPath)) {
            return;
        }

        $tokens = array_values(array_unique(array_filter(array_map(fn (User $u) => $u->fcm_token, $recipients))));
        if ($tokens === []) {
            return;
        }

        $creds = json_decode((string) file_get_contents($credentialsPath), true);
        if (! is_array($creds) || empty($creds['project_id'])) {
            return;
        }

        $accessToken = self::getGoogleAccessToken($creds);
        if (! $accessToken) {
            return;
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$creds['project_id']}/messages:send";

        foreach ($tokens as $token) {
            $dedupKey = 'fcm_dedup_' . md5($token . '|' . $title . '|' . $body);
            if (! \Illuminate\Support\Facades\Cache::add($dedupKey, 1, 15)) {
                continue;
            }

            try {
                $response = Http::withToken($accessToken)
                    ->timeout(5)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => array_map('strval', $data),
                            'android' => [
                                'priority' => 'high',
                                'notification' => [
                                    'channel_id' => 'sakti_custom_notif_v3',
                                    'sound' => 'sakti_notif',
                                    'default_vibrate_timings' => false,
                                    'vibrate_timings' => ['0s', '0.25s', '0.15s', '0.25s'],
                                    'notification_priority' => 'PRIORITY_MAX',
                                    'visibility' => 'PUBLIC',
                                ],
                            ],
                        ],
                    ]);

                if (! $response->successful()) {
                    Log::warning('FCM send rejected', ['status' => $response->status(), 'body' => $response->body()]);
                }
            } catch (\Throwable $e) {
                Log::warning('FCM send failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Kirim Web Push (VAPID) ke perangkat PWA yang sudah berlangganan.
     *
     * @param  array<int, User>  $recipients
     */
    private static function sendWebPushBatch(array $recipients, string $title, string $body, string $url = '/mobile/dashboard'): void
    {
        if (! config('webpush.vapid.public_key') || $recipients === []) {
            return;
        }

        $recipientIds = array_map(fn (User $u) => $u->id, $recipients);
        $subscribedIds = DB::table('push_subscriptions')
            ->where('subscribable_type', User::class)
            ->whereIn('subscribable_id', $recipientIds)
            ->distinct()
            ->pluck('subscribable_id')
            ->all();

        if ($subscribedIds === []) {
            return;
        }

        $subscribedMap = array_flip($subscribedIds);

        foreach ($recipients as $user) {
            if (! isset($subscribedMap[$user->id])) {
                continue;
            }

            try {
                $user->notify(new WebPushNotification($title, $body, $url));
            } catch (\Throwable $e) {
                Log::warning('WebPush batch send failed: ' . $e->getMessage());
            }
        }
    }

    private static function getGoogleAccessToken(array $creds): ?string
    {
        return Cache::remember('fcm_google_access_token', now()->addMinutes(50), function () use ($creds): ?string {
            $clientEmail = $creds['client_email'] ?? '';
            $privateKey = $creds['private_key'] ?? '';
            if ($clientEmail === '' || $privateKey === '') {
                return null;
            }

            $now = time();
            $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = self::base64UrlEncode(json_encode([
                'iss' => $clientEmail,
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signature = '';
            if (! openssl_sign("{$header}.{$claim}", $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
                return null;
            }

            $jwt = "{$header}.{$claim}." . self::base64UrlEncode($signature);

            $res = Http::asForm()->timeout(5)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            return $res->successful() ? $res->json('access_token') : null;
        });
    }

    private static function base64UrlEncode(string $input): string
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }
}
