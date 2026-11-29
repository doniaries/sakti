<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kelengkapan Data Pegawai</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #1e293b; }
        h2 { margin: 0 0 4px; font-size: 15px; }
        .sub { color: #64748b; font-size: 10px; margin-bottom: 12px; }
        .summary { margin-bottom: 12px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: bold; }
        .center { text-align: center; }
        .badge-ok { color: #047857; font-weight: bold; }
        .badge-warn { color: #b45309; font-weight: bold; }
        .badge-err { color: #be123c; font-weight: bold; }
    </style>
</head>
<body>
    <h2>Laporan Kelengkapan Data Pegawai</h2>
    <div class="sub">Dicetak pada {{ now('Asia/Jakarta')->translatedFormat('d F Y H:i') }} WIB</div>

    <div class="summary">
        Total Pegawai Aktif: <strong>{{ $items->count() }}</strong> |
        Lengkap (100%): <strong>{{ $items->where('pct', 100)->count() }}</strong> |
        Belum Lengkap: <strong>{{ $items->where('pct', '<', 100)->count() }}</strong>
    </div>

    <table>
        <thead>
            <tr>
                <th class="center" style="width: 28px;">No</th>
                <th>Nama &amp; NIP</th>
                <th class="center" style="width: 45px;">Skor</th>
                <th class="center" style="width: 110px;">Pendidikan (SD–PT)</th>
                <th>Kekurangan Data</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $idx => $row)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $row['name'] }}</strong><br>
                        <span style="color:#64748b; font-size:10px;">NIP: {{ $row['nip'] }}</span>
                    </td>
                    <td class="center {{ $row['pct'] === 100 ? 'badge-ok' : ($row['pct'] >= 50 ? 'badge-warn' : 'badge-err') }}">
                        {{ $row['pct'] }}%
                    </td>
                    <td class="center">
                        SD:{{ $row['sd'] ? '✓' : '-' }} |
                        SLTP:{{ $row['sltp'] ? '✓' : '-' }} |
                        SLTA:{{ $row['slta'] ? '✓' : '-' }} |
                        PT:{{ $row['pt'] ? '✓' : '-' }}
                    </td>
                    <td>{{ empty($row['missing']) ? 'Lengkap' : implode(', ', $row['missing']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
