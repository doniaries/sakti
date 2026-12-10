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
                <th style="background-color: #f8fafc; color: #334155;">Hari Kerja</th>
                <th style="background-color: #ecfdf5; color: #047857;">Hadir</th>
                <th style="background-color: #fffbeb; color: #b45309;">Telat</th>
                <th style="background-color: #f0f9ff; color: #0369a1;">Izin</th>
                <th style="background-color: #faf5ff; color: #7e22ce;">Sakit</th>
                <th style="background-color: #f0fdfa; color: #0f766e;">Cuti</th>
                <th style="background-color: #eef2ff; color: #4338ca;">DL</th>
                <th style="background-color: #fff1f2; color: #be123c;">Alpa</th>
                <th style="background-color: #ecfdf5; color: #065f46;">Jam Kerja</th>
                <th>% Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                @php
                    $isTopFiltered = filled($sortBy ?? null) && $idx === 0;
                    $activeCol = $sortBy ?? '';
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="left">
                        <strong style="{{ $isTopFiltered ? 'font-size: 13px;' : '' }}">{{ $row['name'] }}</strong>
                        @if ($row['nip'])
                            <br><span style="font-size: 8.5px; color: #64748b;">NIP. {{ $row['nip'] }}</span>
                        @endif
                    </td>
                    <td class="left">{{ $row['bidang'] }}</td>
                    <td style="font-weight: bold; color: #334155;">{{ $hariKerja ?? '-' }}</td>
                    <td style="font-weight: {{ $activeCol === 'hadir' ? '900; font-size: 13px' : 'bold' }}; color: {{ $row['hadir'] > 0 ? '#047857' : '#94a3b8' }};">{{ $row['hadir'] }}</td>
                    <td style="font-weight: {{ $activeCol === 'terlambat' ? '900; font-size: 13px' : 'bold' }}; color: {{ $row['terlambat'] > 0 ? '#b45309' : '#94a3b8' }};">{{ $row['terlambat'] }}</td>
                    <td style="font-weight: {{ $activeCol === 'izin' ? '900; font-size: 13px' : 'bold' }}; color: {{ $row['izin'] > 0 ? '#0369a1' : '#94a3b8' }};">{{ $row['izin'] }}</td>
                    <td style="font-weight: {{ $activeCol === 'sakit' ? '900; font-size: 13px' : 'bold' }}; color: {{ $row['sakit'] > 0 ? '#7e22ce' : '#94a3b8' }};">{{ $row['sakit'] }}</td>
                    <td style="font-weight: {{ $activeCol === 'cuti' ? '900; font-size: 13px' : 'bold' }}; color: {{ $row['cuti'] > 0 ? '#0f766e' : '#94a3b8' }};">{{ $row['cuti'] }}</td>
                    <td style="font-weight: {{ $activeCol === 'dinas_luar' ? '900; font-size: 13px' : 'bold' }}; color: {{ $row['dinas_luar'] > 0 ? '#4338ca' : '#94a3b8' }};">{{ $row['dinas_luar'] }}</td>
                    <td style="font-weight: {{ $activeCol === 'tidak_hadir' ? '900; font-size: 13px' : 'bold' }}; color: {{ $row['tidak_hadir'] > 0 ? '#be123c' : '#94a3b8' }};">{{ $row['tidak_hadir'] }}</td>
                    <td style="font-weight: {{ $activeCol === 'jam_kerja' ? '900; font-size: 12px' : 'bold' }}; color: {{ ($row['total_menit'] ?? 0) > 0 ? '#065f46' : '#94a3b8' }}; white-space: nowrap;">{{ $row['durasi_format'] ?? '-' }}</td>
                    <td class="badge" style="color: {{ $row['persen'] >= 90 ? '#047857' : ($row['persen'] >= 75 ? '#b45309' : '#be123c') }};">{{ $row['persen'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="13">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
