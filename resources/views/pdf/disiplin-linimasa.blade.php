<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Linimasa Kasus Disiplin {{ $kasus->nomor_register }}</title>
    <style>
        body { font-family: "DejaVu Serif", Times, serif; font-size: 10pt; color: #000000; line-height: 1.4; margin: 16px 22px; }
        .kop { border-bottom: 3px double #000000; padding-bottom: 6px; margin-bottom: 12px; text-align: center; }
        .kop h2, .kop h3, .kop p { margin: 1px 0; }
        h4 { margin: 12px 0 4px; font-size: 10.5pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 10px; }
        th, td { border: 1px solid #000000; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { font-weight: bold; text-align: center; }
        table.meta td { border: none; padding: 2px 4px; }
    </style>
</head>
<body>
    <div class="kop">
        <h3>PEMERINTAH KABUPATEN SIJUNJUNG</h3>
        <h2>{{ strtoupper($pengaturan->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAHRAGA') }}</h2>
        <p>LINIMASA PENANGANAN DAN PEMBINAAN DISIPLIN ASN</p>
    </div>

    <table class="meta">
        <tr><td style="width:26%;">Nomor Register</td><td style="width:2%;">:</td><td>{{ $kasus->nomor_register }}</td></tr>
        <tr><td>Nama / Status ASN</td><td>:</td><td>{{ $kasus->pegawai?->name ?? '-' }} ({{ strtoupper(str_replace('_', ' ', $kasus->jenis_asn)) }})</td></tr>
        <tr><td>NIP / NI PPPK</td><td>:</td><td>{{ $kasus->pegawai?->nip ?? '-' }}</td></tr>
        <tr><td>Atasan Langsung</td><td>:</td><td>{{ $kasus->atasanLangsung?->name ?? '-' }}</td></tr>
        <tr><td>Tanggal Dugaan Diketahui</td><td>:</td><td>{{ $kasus->tanggal_dugaan_diketahui?->format('d/m/Y') }} ({{ $kasus->sumber_diketahui }})</td></tr>
        <tr><td>Uraian Dugaan</td><td>:</td><td>{{ $kasus->uraian_dugaan }}</td></tr>
    </table>

    <h4>I. Catatan Temuan dan Upaya Menghubungi Pegawai</h4>
    <table>
        <thead><tr><th style="width:13%;">Tanggal</th><th style="width:17%;">Jenis</th><th style="width:12%;">Kanal</th><th style="width:40%;">Uraian Fakta</th><th style="width:18%;">Pencatat</th></tr></thead>
        <tbody>
            @forelse($kasus->temuans as $t)
                <tr>
                    <td>{{ $t->tanggal_kejadian?->format('d/m/Y') }}</td>
                    <td>{{ $t->jenis_temuan }}</td>
                    <td>{{ $t->kanal_kontak ?? '-' }}</td>
                    <td>{{ $t->uraian_fakta }}</td>
                    <td>{{ $t->creator?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada catatan temuan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>II. Daftar Dokumen Resmi dan Disposisi</h4>
    <table>
        <thead><tr><th style="width:18%;">Tahap</th><th style="width:22%;">Jenis Dokumen</th><th style="width:24%;">Nomor dan Tanggal</th><th style="width:36%;">Ringkasan / Disposisi</th></tr></thead>
        <tbody>
            @forelse($kasus->dokumens as $d)
                <tr>
                    <td>{{ $d->tahap }}</td>
                    <td>{{ $d->jenis_dokumen }}</td>
                    <td>{{ $d->nomor_surat ?? '-' }}<br>{{ $d->tanggal_surat?->format('d/m/Y') }}</td>
                    <td>{{ $d->isi_ringkas }} @if($d->disposisi_pimpinan) <br>Disposisi: {{ $d->disposisi_pimpinan }} @endif</td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada dokumen tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>III. Riwayat Perubahan Status</h4>
    <table>
        <thead><tr><th style="width:16%;">Waktu</th><th style="width:16%;">Dari Status</th><th style="width:16%;">Ke Status</th><th style="width:20%;">Pelaksana</th><th style="width:32%;">Keterangan</th></tr></thead>
        <tbody>
            @foreach($kasus->statusLogs as $log)
                <tr>
                    <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $log->dari_status ?? '-' }}</td>
                    <td>{{ $log->ke_status }}</td>
                    <td>{{ $log->aktor?->name ?? '-' }}</td>
                    <td>{{ $log->catatan }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
