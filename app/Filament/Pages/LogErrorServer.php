<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class LogErrorServer extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBugAnt;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Log Error Server';

    protected static ?string $title = 'Log Error Laravel Server';

    protected static ?int $navigationSort = 98;

    protected string $view = 'filament.pages.log-error-server';

    public string $selectedFile = 'laravel.log';

    public string $levelFilter = 'ERROR';

    public string $search = '';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole(['super_admin', 'superadmin']) ?? false;
    }

    public function mount(): void
    {
        $files = $this->getLogFiles();
        if (! empty($files) && ! isset($files[$this->selectedFile])) {
            $this->selectedFile = (string) array_key_first($files);
        }
    }

    /**
     * @return array<string, string>
     */
    public function getLogFiles(): array
    {
        $logDir = storage_path('logs');
        if (! is_dir($logDir)) {
            return [];
        }

        $result = [];
        $files = File::files($logDir);
        usort($files, fn ($a, $b) => $b->getMTime() <=> $a->getMTime());

        foreach ($files as $file) {
            if (strtolower($file->getExtension()) !== 'log') {
                continue;
            }
            $name = $file->getFilename();
            $sizeKb = round($file->getSize() / 1024, 1);
            $result[$name] = "{$name} ({$sizeKb} KB)";
        }

        return $result;
    }

    /**
     * Baca bagian akhir file log (maks 400 KB) agar tetap cepat meski file log di server sangat besar.
     *
     * @return array<int, array{timestamp: string, env: string, level: string, message: string, trace: string}>
     */
    public function getEntriesProperty(): array
    {
        $path = $this->resolveSafeLogPath($this->selectedFile);
        if (! $path || ! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $maxBytes = 400 * 1024;
        $size = filesize($path) ?: 0;
        if ($size === 0) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if (! $handle) {
            return [];
        }

        if ($size > $maxBytes) {
            fseek($handle, -$maxBytes, SEEK_END);
            fgets($handle); // buang baris pertama yang mungkin terpotong
        }

        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        $pattern = '/^\[(\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:?\d{2}|Z)?)\]\s+([a-zA-Z0-9_-]+)\.([A-Z]+):\s(.*)$/m';
        $matches = [];
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);

        $count = count($matches[0]);
        $entries = [];

        for ($i = 0; $i < $count; $i++) {
            $startOffset = $matches[0][$i][1] + strlen($matches[0][$i][0]);
            $endOffset = ($i + 1 < $count) ? $matches[0][$i + 1][1] : strlen($content);
            $trace = trim(substr($content, $startOffset, $endOffset - $startOffset));

            $level = strtoupper($matches[3][$i][0]);
            $message = trim($matches[4][$i][0]);

            if ($this->levelFilter !== 'ALL' && $level !== $this->levelFilter) {
                continue;
            }

            if ($this->search !== '' && ! str_contains(strtolower($message . ' ' . $trace), strtolower($this->search))) {
                continue;
            }

            $entries[] = [
                'timestamp' => $matches[1][$i][0],
                'env' => $matches[2][$i][0],
                'level' => $level,
                'message' => $message,
                'trace' => $trace,
            ];
        }

        return array_slice(array_reverse($entries), 0, 100);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_log')
                ->label('Muat Ulang')
                ->color('gray')
                ->action(fn () => null),
            Action::make('download_log')
                ->label('Unduh File Log')
                ->color('info')
                ->action(function (): ?BinaryFileResponse {
                    $path = $this->resolveSafeLogPath($this->selectedFile);
                    if (! $path || ! is_file($path)) {
                        Notification::make()->title('File log tidak ditemukan.')->danger()->send();

                        return null;
                    }

                    return response()->download($path, $this->selectedFile);
                }),
            Action::make('clear_log')
                ->label('Bersihkan Log')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Kosongkan File Log?')
                ->modalDescription('Seluruh isi file log yang dipilih akan dikosongkan.')
                ->action(function (): void {
                    $path = $this->resolveSafeLogPath($this->selectedFile);
                    if ($path && is_file($path)) {
                        file_put_contents($path, '');
                        Notification::make()->title("File {$this->selectedFile} berhasil dikosongkan.")->success()->send();
                    }
                }),
        ];
    }

    private function resolveSafeLogPath(string $filename): ?string
    {
        $clean = basename($filename);
        if (! str_ends_with(strtolower($clean), '.log')) {
            return null;
        }

        return storage_path('logs' . DIRECTORY_SEPARATOR . $clean);
    }
}
