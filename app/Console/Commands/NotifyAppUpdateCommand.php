<?php

namespace App\Console\Commands;

use App\Services\PushNotificationService;
use Illuminate\Console\Command;

class NotifyAppUpdateCommand extends Command
{
    protected $signature = 'app:notify-app-update {--ver= : Versi aplikasi (opsional, default membaca changelog.json)}';

    protected $description = 'Kirim notifikasi update APK SAKTI Mobile ke seluruh pengguna aktif';

    public function handle(): int
    {
        $ver = $this->option('ver');
        $result = PushNotificationService::sendAppUpdateNotification(is_string($ver) && $ver !== '' ? $ver : null);
        $this->info($result);

        return self::SUCCESS;
    }
}
