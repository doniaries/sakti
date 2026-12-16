<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Linimasa Kasus Disiplin {{ $kasus->nomor_register }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111827; line-height: 1.4; }
        h2, h3 { margin: 4px 0; }
        .header { border-bottom: 2px solid #111827; padding-bottom: 6px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <div class="header">
        <h3>JEJAK PERLINDUNGAN ATASAN LANGSUNG — LINIMASA KASUS DISIPLIN</h3>
        <p>Register: <strong>{{ $kasus->nomor_register }}</strong> | Pegawai: <strong>{{ $kasus->pegawai?->name }}</strong> ({{ strtoupper($kasus->jenis_asn) }}) | Atasan Langsung: {{ $kasus->atasanLangsung?->name ?? '-' }}</p>
    </div>

    <p><strong>Tanggal Dugaan Diketahui:</strong> {{ $kasus->tanggal_dugaan_diketahui?->format('d/m/Y') }} ({{ $kasus->sumber_diketahui }}) | <strong>Batas 30 Hari (Pengingat Internal):</strong> {{ $kasus->deadline_perbup_30_hari_at?->format('d/m/Y') ?? '-' }}</p>
    <p><strong>Uraian Dugaan:</strong> {{ $kasus->uraian_dugaan }}</p>

    <h4>1. Catatan Temuan & Upaya Menghubungi</h4>
    <table>
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Kanal</th><th>Uraian Fakta</th><th>Pencatat</th></tr></thead>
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
                <tr><td colspan="5">Belum ada catatan temuan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>2. Riwayat Dokumen, Nota Laporan & Arahan</h4>
    <table>
        <thead><tr><th>Tahap</th><th>Jenis Dokumen</th><th>Nomor & Tanggal</th><th>Ringkasan / Disposisi</th></tr></thead>
        <tbody>
            @forelse($kasus->dokumens as $d)
                <tr>
                    <td>{{ $d->tahap }}</td>
                    <td>{{ $d->jenis_dokumen }}</td>
                    <td>{{ $d->nomor_surat ?? '-' }}<br>{{ $d->tanggal_surat?->format('d/m/Y') }}</td>
                    <td>{{ $d->isi_ringkas }} @if($d->disposisi_pimpinan) <br><em>Disposisi: {{ $d->disposisi_pimpinan }}</em> @endif</td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada dokumen.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>3. Log Status Audit Trail</h4>
    <table>
        <thead><tr><th>Waktu</th><th>Dari</th><th>Ke</th><th>Aktor</th><th>Catatan</th></tr></thead>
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
