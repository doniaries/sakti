<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SK Penangguhan Cuti - {{ $izin->user?->name }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11pt; color: #111; line-height: 1.5; margin: 36px; }
        .header { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h2 { margin: 0; font-size: 13pt; text-transform: uppercase; }
        .header p { margin: 2px 0; font-size: 9.5pt; }
        .title { text-align: center; margin: 18px 0 16px; }
        .title h3 { margin: 0; text-decoration: underline; font-size: 12pt; }
        .title p { margin: 4px 0 0; font-size: 10.5pt; }
        table.meta { width: 100%; border-collapse: collapse; margin: 12px 0 16px; }
        table.meta td { padding: 4px 6px; vertical-align: top; }
        .ttd { width: 45%; margin-left: 55%; margin-top: 32px; text-align: center; }
        .ttd .space { height: 64px; }
    </style>
</head>
<body>
    @php
        $tahunAsal = (int) ($izin->tanggal_mulai?->year ?? now()->year);
        $tahunPakai = $tahunAsal + 1;
        $nomorSk = sprintf('SK-TGH/%04d/%d', $izin->id, $tahunAsal);
        $tglKeputusan = $izin->tanggal_keputusan_pybmc?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');
    @endphp

    <div class="header">
        <h2>Pemerintah Kabupaten Sijunjung</h2>
        <h2>Dinas Pariwisata, Pemuda dan Olahraga</h2>
        <p>Muaro Sijunjung</p>
    </div>

    <div class="title">
        <h3>SURAT KEPUTUSAN PENANGGUHAN CUTI TAHUNAN</h3>
        <p>Nomor: {{ $nomorSk }}</p>
    </div>

    <p>Berdasarkan kepentingan dinas yang mendesak, dengan ini diputuskan penangguhan cuti tahunan bagi pegawai:</p>

    <table class="meta">
        <tr><td style="width: 34%;">Nama</td><td style="width: 3%;">:</td><td><strong>{{ $izin->user?->name ?? '-' }}</strong></td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ $izin->user?->nip ?: '-' }}</td></tr>
        <tr><td>Jabatan</td><td>:</td><td>{{ $izin->user?->jabatan?->nama ?? '-' }}</td></tr>
        <tr><td>Unit / Bidang</td><td>:</td><td>{{ $izin->user?->bidang?->nama ?? '-' }}</td></tr>
        <tr><td>Jumlah Hari Ditangguhkan</td><td>:</td><td><strong>{{ (int) $izin->jumlah_hari }} hari kerja</strong></td></tr>
        <tr><td>Tahun Asal &rarr; Tahun Pemakaian</td><td>:</td><td>{{ $tahunAsal }} &rarr; {{ $tahunPakai }} (berlaku s.d. 31 Desember {{ $tahunPakai }})</td></tr>
        <tr><td>Alasan Penangguhan</td><td>:</td><td>{{ $izin->alasan_keputusan_pybmc ?: '-' }}</td></tr>
        <tr><td>Tanggal Keputusan</td><td>:</td><td>{{ $tglKeputusan }}</td></tr>
    </table>

    <p>Sisa cuti yang ditangguhkan dicatat sebagai <strong>Sisa Penangguhan</strong> pada saldo tahun {{ $tahunPakai }} dan berlaku paling lama 1 (satu) tahun.</p>

    <div class="ttd">
        <div>Ditetapkan di Muaro Sijunjung</div>
        <div>Pada tanggal {{ $tglKeputusan }}</div>
        <div style="margin-top: 6px;"><strong>{{ $izin->pybmc?->jabatan?->nama ?? 'Kepala Dinas' }}</strong></div>
        <div class="space"></div>
        <div><strong><u>{{ $izin->pybmc?->name ?? '-' }}</u></strong></div>
        @if ($izin->pybmc?->nip)
            <div>NIP. {{ $izin->pybmc->nip }}</div>
        @endif
    </div>
</body>
</html>
