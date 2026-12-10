<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Absensi Harian</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 18px; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h2 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header p { margin: 3px 0 0; font-size: 11px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; }
        .center { text-align: center; }
        .mono { font-family: monospace; }
        .badge { font-weight: bold; font-size: 10px; text-transform: uppercase; }
        .status-hadir { color: #15803d; background-color: #dcfce7; }
        .status-terlambat { color: #ea580c; background-color: #ffedd5; }
        .status-belum { color: #dc2626; background-color: #fee2e2; }
        .status-izin { color: #0369a1; background-color: #e0f2fe; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $instansi->nama_instansi ?? 'DINAS PARIWISATA PEMUDA DAN OLAHRAGA KABUPATEN SIJUNJUNG' }}</h2>
        <p>Rekap Absensi Pegawai Harian &mdash; {{ $tanggalLabel }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="center" style="width: 32px;">No</th>
                <th>Nama Pegawai</th>
                <th>Bidang</th>
                <th class="center" style="width: 70px;">Masuk</th>
                <th class="center" style="width: 70px;">Pulang</th>
                <th class="center" style="width: 75px;">Jam Kerja</th>
                <th class="center" style="width: 95px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $row)
                @php
                    $stRaw = strtolower(trim((string) ($row['status'] ?? '')));
                    $statusClass = match ($stRaw) {
                        'hadir' => 'status-hadir',
                        'terlambat' => 'status-terlambat',
                        'belum_absen', 'belum absen', 'alpha', 'tidak_hadir' => 'status-belum',
                        'izin', 'sakit', 'cuti', 'dinas_luar', 'dl' => 'status-izin',
                        default => 'status-belum',
                    };
                @endphp
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['bidang'] }}</td>
                    <td class="center mono">{{ $row['jam_masuk'] }}</td>
                    <td class="center mono">{{ $row['jam_pulang'] }}</td>
                    <td class="center">{{ $row['durasi'] }}</td>
                    <td class="center badge {{ $statusClass }}">{{ str_replace('_', ' ', $row['status']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center">Tidak ada data pegawai.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
