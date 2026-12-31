<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SisaCutiPegawai2026Seeder extends Seeder
{
    public function run(): void
    {
        $csvPath = database_path('seeders/data/data-cuti-pegawai-2026.csv');
        if (! file_exists($csvPath)) {
            $this->command?->error("File CSV tidak ditemukan: {$csvPath}");

            return;
        }

        $handle = fopen($csvPath, 'r');
        if (! $handle) {
            return;
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return;
        }

        $updated = 0;
        $notFound = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 8) {
                continue;
            }

            $nama = trim((string) $row[1]);
            $nip = preg_replace('/\s+/', '', (string) $row[2]);
            $jatah = (int) $row[4];
            $sisaCarryOver2026 = max(0, (int) $row[7]);

            $user = $nip !== ''
                ? User::query()->whereRaw("REPLACE(nip, ' ', '') = ?", [$nip])->first()
                : null;

            if (! $user) {
                $notFound[] = "{$nama} ({$nip})";
                continue;
            }

            $user->forceFill([
                'kuota_cuti' => $jatah > 0 ? $jatah : 12,
                'sisa_cuti_n_1' => $sisaCarryOver2026,
                'cuti_n_1_ditangguhkan' => $sisaCarryOver2026 > 6,
            ])->save();

            $updated++;
        }

        fclose($handle);

        $this->command?->info("Berhasil memperbarui sisa cuti 2026 (N-1 untuk 2027): {$updated} pegawai.");
        if (! empty($notFound)) {
            $this->command?->warn('NIP tidak ditemukan (' . count($notFound) . '): ' . implode(', ', array_slice($notFound, 0, 10)));
        }
    }
}
