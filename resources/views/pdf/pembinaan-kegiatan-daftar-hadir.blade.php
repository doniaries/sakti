<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir Kegiatan Pembinaan</title>
    <style>
        body { font-family: "DejaVu Serif", Times, serif; font-size: 10.5pt; color: #000000; line-height: 1.4; margin: 16px 22px; }
        .kop { text-align: center; border-bottom: 3px double #000000; padding-bottom: 6px; margin-bottom: 12px; }
        h2, h3, p { margin: 2px 0; }
        .judul { text-align: center; font-weight: bold; font-size: 11.5pt; margin: 10px 0 12px; text-decoration: underline; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 2px 4px; vertical-align: top; }
        table.hadir { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.hadir th, table.hadir td { border: 1px solid #000000; padding: 4px 6px; text-align: left; }
        table.hadir th { font-weight: bold; text-align: center; }
        .ttd-right { width: 45%; margin-left: auto; margin-top: 24px; text-align: center; }
    </style>
</head>
<body>
    <div class="kop">
        <h3>PEMERINTAH KABUPATEN SIJUNJUNG</h3>
        <h2>{{ strtoupper($pengaturan->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAHRAGA') }}</h2>
        <p>{{ $pengaturan->alamat_kantor ?? 'Muaro Sijunjung, Kabupaten Sijunjung, Sumatera Barat' }}</p>
    </div>

    <div class="judul">BERITA ACARA DAN DAFTAR HADIR KEGIATAN PEMBINAAN ASN</div>

    <table class="meta">
        <tr><td style="width:26%;">Nama Kegiatan</td><td style="width:2%;">:</td><td><strong>{{ $kegiatan->judul }}</strong></td></tr>
        <tr><td>Tanggal</td><td>:</td><td>{{ $kegiatan->tanggal?->locale('id')->translatedFormat('d F Y') }}</td></tr>
        <tr><td>Waktu</td><td>:</td><td>{{ $kegiatan->waktu_mulai ? substr((string) $kegiatan->waktu_mulai, 0, 5) : '-' }} s.d. {{ $kegiatan->waktu_selesai ? substr((string) $kegiatan->waktu_selesai, 0, 5) : 'Selesai' }} WIB</td></tr>
        <tr><td>Tempat / Media</td><td>:</td><td>{{ $kegiatan->tempat_media ?? '-' }}</td></tr>
        <tr><td>Pembina / Narasumber</td><td>:</td><td>{{ $kegiatan->pembina?->name ?? '-' }}</td></tr>
        <tr><td>Materi</td><td>:</td><td>{{ $kegiatan->materi?->judul ?? '-' }}</td></tr>
    </table>

    <table class="hadir">
        <thead>
            <tr>
                <th style="width:6%;">No</th>
                <th style="width:28%;">Nama Pegawai</th>
                <th style="width:20%;">NIP / NI PPPK</th>
                <th style="width:18%;">Unit Kerja</th>
                <th style="width:10%;">Status</th>
                <th style="width:18%;">Waktu Hadir</th>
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
                    <td style="text-align:center;">{{ $p->waktu_absen?->format('d/m/Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Belum ada peserta tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd-right">
        Muaro Sijunjung, {{ ($kegiatan->tanggal ?? now())->locale('id')->translatedFormat('d F Y') }}<br>
        Pembina / Penanggung Jawab,<br><br><br><br>
        <strong><u>{{ $kegiatan->pembina?->name ?? '....................' }}</u></strong><br>
        NIP. {{ $kegiatan->pembina?->nip ?? '....................' }}
    </div>
</body>
</html>
