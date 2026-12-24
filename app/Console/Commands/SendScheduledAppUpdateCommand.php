<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PushNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class SendScheduledAppUpdateCommand extends Command
{
    protected $signature = 'sakti:send-scheduled-app-update';

    protected $description = 'Kirim notifikasi update aplikasi APK sesuai jadwal tanggal dan jam yang diatur';

    public const SCHEDULE_FILE = 'app/app_update_schedule.json';

    public function handle(): int
    {
        $path = storage_path(self::SCHEDULE_FILE);
        if (! File::exists($path)) {
            return self::SUCCESS;
        }

        $data = json_decode((string) File::get($path), true);
        if (! is_array($data)) {
            return self::SUCCESS;
        }

        $scheduledAt = $data['scheduled_at'] ?? null;
        if (! $scheduledAt || ! empty($data['sent_at'])) {
            return self::SUCCESS;
        }

        $targetTime = Carbon::parse($scheduledAt);
        if ($targetTime->isFuture()) {
            return self::SUCCESS;
        }

        $message = PushNotificationService::sendAppUpdateNotification();

        $data['sent_at'] = now()->toIso8601String();
        $data['result'] = $message;
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->info('Notifikasi update aplikasi terjadwal terkirim: ' . $message);

        return self::SUCCESS;
    }
}
