<?php

namespace App\Services;

use App\Models\AbsensiHarian;
use App\Models\HariLibur;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class AbsensiRekapService
{
    public static function hitungHariKerja(Carbon $startDate, Carbon $endDate): int
    {
        $todayEnd = now()->endOfDay();
        if ($endDate->gt($todayEnd)) {
            $endDate = $todayEnd;
        }

        if ($startDate->gt($endDate)) {
            return 0;
        }

        $liburSet = HariLibur::query()
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('tanggal')
            ->map(fn ($d): string => Carbon::parse($d)->toDateString())
            ->flip();

        $hariKerja = 0;
        foreach (CarbonPeriod::create($startDate, $endDate) as $day) {
            if (! $day->isWeekend() && ! $liburSet->has($day->toDateString())) {
                $hariKerja++;
            }
        }

        return $hariKerja;
    }

    /**
     * Rekap agregasi kehadiran per pegawai untuk periode bulan/tahun.
     */
    public static function rekapBulanan(Collection $pegawais, int $tahun, int $bulan): array
    {
        $startDate = Carbon::create($tahun, $bulan > 0 ? $bulan : 1, 1)->startOfDay();
        $endDate = Carbon::create($tahun, $bulan > 0 ? $bulan : 12, 1)->endOfMonth()->endOfDay();
        $hariKerja = self::hitungHariKerja($startDate, $endDate);

        $userIds = $pegawais->pluck('id')->all();
        $statsByUser = empty($userIds)
            ? collect()
            : AbsensiHarian::query()
                ->selectRaw("
                    user_id,
                    SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat,
                    SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
                    SUM(CASE WHEN status = 'cuti' THEN 1 ELSE 0 END) as cuti,
                    SUM(CASE WHEN status IN ('dinas_luar', 'dl') THEN 1 ELSE 0 END) as dinas_luar,
                    SUM(CASE WHEN status IN ('tidak_hadir', 'alpa') THEN 1 ELSE 0 END) as tidak_hadir,
                    SUM(CASE WHEN tanggal >= '2026-12-01' AND jam_masuk IS NOT NULL AND jam_pulang IS NOT NULL AND jam_pulang > jam_masuk THEN TIMESTAMPDIFF(MINUTE, jam_masuk, jam_pulang) ELSE 0 END) as total_menit,
                    SUM(CASE WHEN tanggal >= '2026-12-01' AND jam_masuk IS NOT NULL AND jam_pulang IS NOT NULL AND TIMESTAMPDIFF(MINUTE, jam_masuk, jam_pulang) > 450 THEN 1 ELSE 0 END) as hari_lebih_jam,
                    COUNT(*) as total
                ")
                ->whereIn('user_id', $userIds)
                ->whereYear('tanggal', $tahun)
                ->when($bulan > 0, fn ($q) => $q->whereMonth('tanggal', $bulan))
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');

        $rows = $pegawais->map(function (User $pegawai) use ($statsByUser, $hariKerja): array {
            $s = $statsByUser->get($pegawai->id);
            $hadir = (int) ($s->hadir ?? 0);
            $terlambat = (int) ($s->terlambat ?? 0);
            $izin = (int) ($s->izin ?? 0);
            $sakit = (int) ($s->sakit ?? 0);
            $cuti = (int) ($s->cuti ?? 0);
            $dl = (int) ($s->dinas_luar ?? 0);
            $alpaExplicit = (int) ($s->tidak_hadir ?? 0);
            $total = (int) ($s->total ?? 0);
            $recordedNonAlpa = $hadir + $terlambat + $izin + $sakit + $cuti + $dl;
            $unrecordedAlpa = $hariKerja > 0 ? max(0, $hariKerja - $recordedNonAlpa - $alpaExplicit) : 0;
            $alpa = $alpaExplicit + $unrecordedAlpa;
            $masukEfektif = $hadir + $terlambat + $dl;
            $pembagi = $hariKerja > 0 ? $hariKerja : $total;
            $persen = $pembagi > 0 ? min(100, (int) round(($masukEfektif / $pembagi) * 100)) : 0;

            return [
                'id' => $pegawai->id,
                'name' => $pegawai->name,
                'nip' => $pegawai->nip ?: '-',
                'jabatan' => $pegawai->jabatan?->nama ?? '-',
                'bidang' => $pegawai->bidang?->nama ?? '-',
                'avatar_url' => $pegawai->getFilamentAvatarUrl(),
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'izin' => $izin,
                'sakit' => $sakit,
                'cuti' => $cuti,
                'dinas_luar' => $dl,
                'tidak_hadir' => $alpa,
                'total' => $total,
                'persen' => $persen,
                'total_menit' => (int) ($s->total_menit ?? 0),
                'hari_lebih_jam' => (int) ($s->hari_lebih_jam ?? 0),
                'durasi_format' => (int) ($s->total_menit ?? 0) > 0 ? AbsensiHarian::formatDurasiJamMenit((int) ($s->total_menit ?? 0)) : '-',
            ];
        });

        return [
            'rows' => $rows,
            'hariKerja' => $hariKerja,
        ];
    }

    /**
     * Rekap kehadiran per pegawai untuk tanggal tertentu (per hari).
     */
    public static function rekapHarian(Collection $pegawais, string $tanggal): Collection
    {
        $userIds = $pegawais->pluck('id')->all();
        $absensiByUser = empty($userIds)
            ? collect()
            : AbsensiHarian::query()
                ->whereIn('user_id', $userIds)
                ->whereDate('tanggal', $tanggal)
                ->get(['id', 'user_id', 'jam_masuk', 'jam_pulang', 'status', 'jenis_kehadiran', 'keterangan'])
                ->keyBy('user_id');

        return $pegawais->map(function (User $pegawai) use ($absensiByUser): array {
            /** @var AbsensiHarian|null $ab */
            $ab = $absensiByUser->get($pegawai->id);
            $status = $ab?->status instanceof \BackedEnum ? $ab->status->value : (string) ($ab?->status ?? 'belum_absen');

            return [
                'id' => $pegawai->id,
                'name' => $pegawai->name,
                'nip' => $pegawai->nip ?: '-',
                'jabatan' => $pegawai->jabatan?->nama ?? '-',
                'bidang' => $pegawai->bidang?->nama ?? '-',
                'avatar_url' => $pegawai->getFilamentAvatarUrl(),
                'jam_masuk' => $ab?->jam_masuk ? substr((string) $ab->jam_masuk, 0, 5) : '-',
                'jam_pulang' => $ab?->jam_pulang ? substr((string) $ab->jam_pulang, 0, 5) : '-',
                'status' => $status,
                'durasi' => $ab ? AbsensiHarian::formatDurasiJamMenit($ab->hitungMenitKerjaEfektif()) : '-',
            ];
        });
    }
}
