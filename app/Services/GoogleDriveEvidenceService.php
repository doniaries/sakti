<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GoogleDriveEvidenceService
{
    public const SURAT_TUGAS_DRIVE_FOLDER_ID = '166WmCRm3RVGRfIzgi2tXwucRIt2wiMk5';

    /** @var array<string, array{id: string, label: string}> */
    public const SURAT_TUGAS_DRIVE_FOLDERS = [
        'umum' => [
            'id' => '166WmCRm3RVGRfIzgi2tXwucRIt2wiMk5',
            'label' => 'Dokumentasi Umum',
        ],
        'cfd' => [
            'id' => '1oXzP_vBLrCGOpYUxZ9kL8JaGmu9y2JM3',
            'label' => 'Car Free Day (CFD)',
        ],
        'cfn' => [
            'id' => '1hWi_seVqhjdEfeVuoaoMUOCwc50XrYof',
            'label' => 'Car Free Night (CFN)',
        ],
    ];

    public static function detectSuratTugasFolderKey(string $namaKegiatan): string
    {
        $lower = mb_strtolower($namaKegiatan);
        if (str_contains($lower, 'cfn') || str_contains($lower, 'car free night')) {
            return 'cfn';
        }
        if (str_contains($lower, 'cfd') || str_contains($lower, 'car free day')) {
            return 'cfd';
        }

        return 'umum';
    }

    /**
     * Unggah foto bukti LHK ke Google Drive milik pegawai, buat folder
     * sakti-lhk-evidence-{tanggal}, buka akses publiknya, dan kembalikan URL Drive.
     */
    public static function uploadEvidencePhoto(User $user, UploadedFile $file, string $tanggal): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $fileName = 'lhk-' . $tanggal . '-' . now()->format('His') . '-' . substr(md5((string) $user->id . microtime()), 0, 6) . '.' . $ext;

        return self::uploadToFolder($user, $file, 'sakti-lhk-evidence-' . $tanggal, $fileName);
    }

    /**
     * Unggah foto dokumentasi Surat Tugas Tim Kreatif langsung ke folder Google Drive resmi Dinas.
     */
    public static function uploadSuratTugasPhoto(
        User $user,
        UploadedFile $file,
        string $nomorAtauJudul,
        string $tahun,
        string $folderKey = 'umum'
    ): string {
        $cleanFolder = trim(preg_replace('/[^A-Za-z0-9 _-]+/', '-', $nomorAtauJudul) ?? 'Acara', '- ');
        $cleanFolder = mb_substr($cleanFolder ?: 'Acara', 0, 60);
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $fileName = 'st-' . now()->format('Ymd-His') . '-' . substr(md5((string) $user->id . microtime()), 0, 5) . '.' . $ext;
        $parentId = self::SURAT_TUGAS_DRIVE_FOLDERS[$folderKey]['id'] ?? self::SURAT_TUGAS_DRIVE_FOLDER_ID;

        return self::uploadToFolder($user, $file, "{$tahun}/{$cleanFolder}", $fileName, $parentId);
    }

    /**
     * Helper bersama untuk mengunggah file ke folder Google Drive tertentu & membuka akses publiknya.
     */
    public static function uploadToFolder(User $user, UploadedFile $file, string $folderName, string $fileName, ?string $parentFolderId = null): string
    {
        $accessToken = self::getValidAccessToken($user);
        if (! $accessToken) {
            throw new RuntimeException('Akun Google Drive belum terhubung atau sesi akses telah berakhir. Silakan hubungkan ulang Google Drive Anda.');
        }

        $folderId = self::findOrCreatePublicFolder($accessToken, $folderName, $parentFolderId);

        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $binary = (string) file_get_contents($file->getRealPath());

        $boundary = 'sakti_drive_' . bin2hex(random_bytes(8));
        $metadata = json_encode([
            'name' => $fileName,
            'parents' => [$folderId],
        ]);

        $multipartBody = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . "{$metadata}\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$mimeType}\r\n\r\n"
            . "{$binary}\r\n"
            . "--{$boundary}--";

        $uploadRes = Http::withToken($accessToken)
            ->timeout(30)
            ->withBody($multipartBody, "multipart/related; boundary={$boundary}")
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true&fields=id,webViewLink');

        if (! $uploadRes->successful()) {
            Log::warning('Google Drive upload failed', ['status' => $uploadRes->status(), 'body' => $uploadRes->body()]);
            throw new RuntimeException('Gagal mengunggah foto ke Google Drive. Pastikan kuota Drive cukup atau hubungkan ulang akun Google Anda.');
        }

        $fileId = (string) $uploadRes->json('id');
        if ($fileId === '') {
            throw new RuntimeException('ID file Google Drive tidak ditemukan setelah unggah.');
        }

        self::makeAnyoneReader($accessToken, $fileId);

        return "https://drive.google.com/file/d/{$fileId}/view?usp=sharing";
    }

    /**
     * Dapatkan access token valid; refresh otomatis bila sudah kedaluwarsa.
     */
    private static function getValidAccessToken(User $user): ?string
    {
        if (
            filled($user->google_drive_token)
            && $user->google_drive_token_expires_at
            && $user->google_drive_token_expires_at->isFuture()
        ) {
            return (string) $user->google_drive_token;
        }

        if (blank($user->google_drive_refresh_token)) {
            return filled($user->google_drive_token) ? (string) $user->google_drive_token : null;
        }

        $res = Http::asForm()
            ->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'refresh_token' => (string) $user->google_drive_refresh_token,
                'grant_type' => 'refresh_token',
            ]);

        if (! $res->successful() || blank($res->json('access_token'))) {
            Log::warning('Google Drive token refresh failed', ['user_id' => $user->id, 'body' => $res->body()]);

            return null;
        }

        $newToken = (string) $res->json('access_token');
        $expiresIn = max(60, (int) $res->json('expires_in', 3500));

        $user->forceFill([
            'google_drive_token' => $newToken,
            'google_drive_token_expires_at' => now()->addSeconds($expiresIn - 60),
        ])->save();

        return $newToken;
    }

    /**
     * Cari folder di Google Drive user; jika belum ada, buat baru dan buka akses publiknya.
     */
    private static function findOrCreatePublicFolder(string $accessToken, string $folderName, ?string $initialParentId = null): string
    {
        if (preg_match('/^sakti-lhk-evidence-(\d{4})-(\d{2})-(\d{2})$/', $folderName, $m)) {
            $date = \Carbon\Carbon::createFromFormat('Y-m-d', "{$m[1]}-{$m[2]}-{$m[3]}")->locale('id');
            $segments = ['Sakti', 'Evidence', $m[1], $date->translatedFormat('m - F'), $m[3]];
        } else {
            $segments = array_values(array_filter(explode('/', trim($folderName, '/'))));
        }

        $parentId = $initialParentId;
        foreach ($segments as $segment) {
            $escapedName = str_replace("'", "\\'", $segment);
            $parentClause = $parentId ? "'{$parentId}' in parents" : "'root' in parents";
            $query = "name='{$escapedName}' and mimeType='application/vnd.google-apps.folder' and trashed=false and {$parentClause}";

            $searchRes = Http::withToken($accessToken)
                ->timeout(10)
                ->get('https://www.googleapis.com/drive/v3/files', [
                    'q' => $query,
                    'fields' => 'files(id,name)',
                    'pageSize' => 1,
                    'supportsAllDrives' => 'true',
                    'includeItemsFromAllDrives' => 'true',
                ]);

            $existingId = $searchRes->successful() ? (string) ($searchRes->json('files.0.id') ?? '') : '';
            if ($existingId !== '') {
                $parentId = $existingId;
                continue;
            }

            $payload = [
                'name' => $segment,
                'mimeType' => 'application/vnd.google-apps.folder',
            ];
            if ($parentId) {
                $payload['parents'] = [$parentId];
            }

            $createRes = Http::withToken($accessToken)
                ->timeout(10)
                ->post('https://www.googleapis.com/drive/v3/files?supportsAllDrives=true&fields=id', $payload);

            if (! $createRes->successful() || blank($createRes->json('id'))) {
                $apiError = $createRes->json('error.message') ?: ('HTTP ' . $createRes->status());
                Log::warning('Google Drive folder creation failed', ['status' => $createRes->status(), 'body' => $createRes->body()]);
                throw new RuntimeException("Gagal membuat folder {$segment} di Google Drive ({$apiError}). Silakan klik 'Ganti akun Drive' untuk hubungkan ulang.");
            }

            $parentId = (string) $createRes->json('id');
            self::makeAnyoneReader($accessToken, $parentId);
        }

        return (string) $parentId;
    }

    /**
     * Buka akses berbagi file/folder menjadi 'Siapa saja yang memiliki link' (reader).
     */
    private static function makeAnyoneReader(string $accessToken, string $fileId): void
    {
        $res = Http::withToken($accessToken)
            ->timeout(10)
            ->post("https://www.googleapis.com/drive/v3/files/{$fileId}/permissions", [
                'role' => 'reader',
                'type' => 'anyone',
            ]);

        if (! $res->successful()) {
            Log::warning('Google Drive permission update failed', ['file_id' => $fileId, 'body' => $res->body()]);
        }
    }
}
