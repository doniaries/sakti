<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Statistik Absensi Pegawai</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 18px; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h2 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .header p { margin: 3px 0 0; font-size: 10px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: center; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        td.left { text-align: left; }
        .badge { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Rekap Statistik Absensi Pegawai</h2>
        <p>{{ $instansi?->nama ?? 'Dinas Pariwisata Pemuda dan Olahraga Kabupaten Sijunjung' }} • Periode: {{ $periodeLabel }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 26%;">Nama / NIP</th>
                <th style="width: 18%;">Bidang</th>
                <th>Hadir</th>
                <th>Telat</th>
                <th>Izin</th>
                <th>Sakit</th>
                <th>Cuti</th>
                <th>DL</th>
                <th>Alpa</th>
                <th>% Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="left">
                        <strong>{{ $row['name'] }}</strong>
                        @if ($row['nip'])
                            <br><span style="font-size: 8.5px; color: #64748b;">NIP. {{ $row['nip'] }}</span>
                        @endif
                    </td>
                    <td class="left">{{ $row['bidang'] }}</td>
                    <td>{{ $row['hadir'] }}</td>
                    <td>{{ $row['terlambat'] }}</td>
                    <td>{{ $row['izin'] }}</td>
                    <td>{{ $row['sakit'] }}</td>
                    <td>{{ $row['cuti'] }}</td>
                    <td>{{ $row['dinas_luar'] }}</td>
                    <td>{{ $row['tidak_hadir'] }}</td>
                    <td class="badge">{{ $row['persen'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
