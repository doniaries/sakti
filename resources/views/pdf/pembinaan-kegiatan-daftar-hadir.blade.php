<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir & Kegiatan Pembinaan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111827; line-height: 1.4; }
        .kop { text-align: center; border-bottom: 3px double #111827; padding-bottom: 8px; margin-bottom: 12px; }
        h2, h3, p { margin: 2px 0; }
        .judul { text-align: center; font-weight: bold; font-size: 12.5px; margin: 10px 0 12px; text-decoration: underline; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 3px 6px; vertical-align: top; }
        table.hadir { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.hadir th, table.hadir td { border: 1px solid #9ca3af; padding: 5px; text-align: left; }
        table.hadir th { background: #f3f4f6; text-align: center; }
        .ttd-box { margin-top: 24px; width: 100%; }
        .ttd-right { width: 42%; margin-left: auto; text-align: center; }
    </style>
</head>
<body>
    <div class="kop">
        <h3>PEMERINTAH KABUPATEN SIJUNJUNG</h3>
        <h2>{{ strtoupper($pengaturan->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAHRAGA') }}</h2>
        <p>{{ $pengaturan->alamat_kantor ?? 'Kabupaten Sijunjung, Sumatera Barat' }}</p>
    </div>

    <div class="judul">BERITA ACARA & DAFTAR HADIR KEGIATAN PEMBINAAN ASN</div>

    <table class="meta">
        <tr><td style="width:26%;">Nama Kegiatan</td><td style="width:2%;">:</td><td><strong>{{ $kegiatan->judul }}</strong></td></tr>
        <tr><td>Tanggal</td><td>:</td><td>{{ $kegiatan->tanggal?->format('d/m/Y') }}</td></tr>
        <tr><td>Waktu</td><td>:</td><td>{{ $kegiatan->waktu_mulai ? substr((string) $kegiatan->waktu_mulai, 0, 5) : '-' }} s.d. {{ $kegiatan->waktu_selesai ? substr((string) $kegiatan->waktu_selesai, 0, 5) : 'Selesai' }} WIB</td></tr>
        <tr><td>Tempat / Media</td><td>:</td><td>{{ $kegiatan->tempat_media ?? '-' }}</td></tr>
        <tr><td>Pembina / Narasumber</td><td>:</td><td>{{ $kegiatan->pembina?->name ?? '-' }}</td></tr>
        <tr><td>Materi Terkait</td><td>:</td><td>{{ $kegiatan->materi?->judul ?? '-' }}</td></tr>
    </table>

    <table class="hadir">
        <thead>
            <tr>
                <th style="width:5%;">No</th>
                <th style="width:28%;">Nama Pegawai</th>
                <th style="width:20%;">NIP / NI PPPK</th>
                <th style="width:17%;">Bidang</th>
                <th style="width:12%;">Status</th>
                <th style="width:18%;">TTD / Waktu Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kegiatan->pesertas as $idx => $p)
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td>{{ $p->user?->name ?? '-' }}</td>
                    <td>{{ $p->user?->nip ?? '-' }}</td>
                    <td>{{ $p->user?->bidang?->nama ?? '-' }}</td>
                    <td style="text-align:center;">{{ strtoupper($p->status_hadir) }}</td>
                    <td style="text-align:center; font-size:9px;">
                        Disetujui Digital<br>{{ $p->waktu_absen?->format('d/m/Y H:i') ?? '-' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Belum ada peserta yang mengisi daftar hadir.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd-box">
        <div class="ttd-right">
            Sijunjung, {{ $kegiatan->tanggal?->format('d/m/Y') ?? now()->format('d/m/Y') }}<br>
            Pembina / Penanggung Jawab,<br><br><br><br>
            <strong><u>{{ $kegiatan->pembina?->name ?? '-' }}</u></strong><br>
            NIP. {{ $kegiatan->pembina?->nip ?? '-' }}
        </div>
    </div>
</body>
</html>
