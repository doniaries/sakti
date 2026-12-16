<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Triwulan Disiplin ASN</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111827; line-height: 1.4; }
        .kop { text-align: center; border-bottom: 3px double #111827; padding-bottom: 8px; margin-bottom: 12px; }
        h2, h3, p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 14px; }
        th, td { border: 1px solid #d1d5db; padding: 5px; text-align: left; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <div class="kop">
        <h3>PEMERINTAH KABUPATEN SIJUNJUNG</h3>
        <h2>{{ strtoupper($pengaturan->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAHRAGA') }}</h2>
        <p>LAPORAN TRIWULAN PEMBINAAN & PENEGAKAN DISIPLIN ASN (SE BUPATI 800/211/BKPSDM-2026)</p>
        <p>Kepada Yth. Pejabat Pembina Kepegawaian c.q. Kepala BKPSDM Kabupaten Sijunjung</p>
    </div>

    <p><strong>Periode:</strong> Triwulan {{ $laporan->triwulan }} Tahun {{ $laporan->tahun }} ({{ $laporan->periode_mulai?->format('d/m/Y') }} s.d. {{ $laporan->periode_selesai?->format('d/m/Y') }})</p>
    @php($r = $laporan->ringkasan_data ?? [])

    <h4>A. Rekapitulasi Pembinaan, Konsultasi & Penegakan Disiplin (Terpisah PNS & PPPK)</h4>
    <table>
        <thead><tr><th>Kategori</th><th>Jumlah Total</th><th>Pembinaan Awal / Proses</th><th>Selesai / Pemulihan</th></tr></thead>
        <tbody>
            <tr><td>1. Kegiatan Pembekalan Rutin</td><td>{{ $r['kegiatan_pembekalan']['jumlah_kegiatan'] ?? 0 }} kegiatan ({{ $r['kegiatan_pembekalan']['total_peserta'] ?? 0 }} peserta)</td><td>-</td><td>{{ $r['kegiatan_pembekalan']['kegiatan_selesai'] ?? 0 }} selesai</td></tr>
            <tr><td>2. Kasus Disiplin PNS (PP 94/2021)</td><td>{{ $r['pns']['total_kasus'] ?? 0 }}</td><td>Pembinaan: {{ $r['pns']['pembinaan_awal'] ?? 0 }} | Formal: {{ $r['pns']['proses_formal'] ?? 0 }}</td><td>{{ $r['pns']['pemulihan'] ?? 0 }}</td></tr>
            <tr><td>3. Kasus Disiplin PPPK (PP 49/2018)</td><td>{{ $r['pppk']['total_kasus'] ?? 0 }}</td><td>Pembinaan: {{ $r['pppk']['pembinaan_awal'] ?? 0 }} | Formal: {{ $r['pppk']['proses_formal'] ?? 0 }}</td><td>{{ $r['pppk']['pemulihan'] ?? 0 }}</td></tr>
            <tr><td>4. Konsultasi & Pengaduan (Anonim)</td><td>{{ $r['konsultasi_pengaduan']['total_tiket'] ?? 0 }}</td><td>{{ $r['konsultasi_pengaduan']['proses'] ?? 0 }}</td><td>{{ $r['konsultasi_pengaduan']['selesai'] ?? 0 }}</td></tr>
        </tbody>
    </table>

    <h4>B. Daftar Kegiatan Pembekalan</h4>
    <table>
        <thead><tr><th>Tanggal</th><th>Judul Kegiatan</th><th>Pembina</th><th>Peserta</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($kegiatans as $kg)
                <tr>
                    <td>{{ $kg->tanggal?->format('d/m/Y') }}</td>
                    <td>{{ $kg->judul }}</td>
                    <td>{{ $kg->pembina?->name ?? '-' }}</td>
                    <td>{{ $kg->pesertas_count }}</td>
                    <td>{{ strtoupper($kg->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada kegiatan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>C. Daftar Kasus Disiplin Periode Ini</h4>
    <table>
        <thead><tr><th>Register</th><th>Pegawai</th><th>Status ASN</th><th>Tahap Saat Ini</th><th>Hukuman / Keterangan</th></tr></thead>
        <tbody>
            @forelse($kasusList as $ks)
                <tr>
                    <td>{{ $ks->nomor_register }}</td>
                    <td>{{ $ks->pegawai?->name }}</td>
                    <td>{{ strtoupper($ks->jenis_asn) }}</td>
                    <td>{{ $ks->status_label }}</td>
                    <td>{{ $ks->jenis_hukuman ?? 'Dalam pembinaan' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada kasus disiplin pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p style="margin-top: 24px; text-align: right;">
        Disetujui Kepala Dinas: <strong>{{ $laporan->penyetujuKadis?->name ?? 'Menunggu Persetujuan' }}</strong>
        @if($laporan->disetujui_at) ({{ $laporan->disetujui_at->format('d/m/Y H:i') }}) @endif
    </p>
</body>
</html>
