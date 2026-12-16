<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Triwulan Disiplin ASN</title>
    <style>
        body { font-family: "DejaVu Serif", Times, serif; font-size: 10pt; color: #000000; line-height: 1.4; margin: 16px 22px; }
        .kop { text-align: center; border-bottom: 3px double #000000; padding-bottom: 6px; margin-bottom: 12px; }
        h2, h3, p { margin: 2px 0; }
        h4 { margin: 12px 0 4px; font-size: 10.5pt; }
        table { width: 100%; border-collapse: collapse; margin: 6px 0 12px; }
        th, td { border: 1px solid #000000; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { font-weight: bold; text-align: center; }
        .ttd-right { width: 45%; margin-left: auto; margin-top: 24px; text-align: center; }
    </style>
</head>
<body>
    @php
        $r = $laporan->ringkasan_data ?? [];
        $kadis = $laporan->penyetujuKadis;
    @endphp
    <div class="kop">
        <h3>PEMERINTAH KABUPATEN SIJUNJUNG</h3>
        <h2>{{ strtoupper($pengaturan->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAHRAGA') }}</h2>
        <p>{{ $pengaturan->alamat_kantor ?? 'Muaro Sijunjung, Kabupaten Sijunjung, Sumatera Barat' }}</p>
    </div>

    <p style="text-align:center; font-weight:bold; text-decoration:underline; margin-bottom:10px;">
        LAPORAN TRIWULAN PEMBINAAN DAN PENEGAKAN DISIPLIN ASN<br>
        TRIWULAN {{ $laporan->triwulan }} TAHUN {{ $laporan->tahun }}
    </p>

    <p><strong>Kepada Yth.:</strong> Pejabat Pembina Kepegawaian c.q. Kepala BKPSDM Kabupaten Sijunjung</p>
    <p><strong>Periode Laporan:</strong> {{ $laporan->periode_mulai?->format('d/m/Y') }} s.d. {{ $laporan->periode_selesai?->format('d/m/Y') }}</p>
    <p><strong>Dasar Pelaporan:</strong> Surat Edaran Bupati Sijunjung Nomor 800/211/BKPSDM-2026.</p>

    <h4>I. Pendahuluan</h4>
    <p>Laporan ini memuat rekapitulasi pelaksanaan pembekalan nilai dasar ASN, pembinaan awal, layanan konsultasi dan pengaduan (tanpa membuka identitas pelapor), serta penegakan disiplin PNS dan PPPK selama Triwulan {{ $laporan->triwulan }} Tahun {{ $laporan->tahun }}.</p>

    <h4>II. Rekapitulasi Data Pembinaan dan Penegakan Disiplin</h4>
    <table>
        <thead><tr><th>Uraian</th><th>Jumlah</th><th>Dalam Proses / Pembinaan</th><th>Selesai / Pemulihan</th></tr></thead>
        <tbody>
            <tr><td>Kegiatan Pembekalan Rutin</td><td>{{ $r['kegiatan_pembekalan']['jumlah_kegiatan'] ?? 0 }} kegiatan ({{ $r['kegiatan_pembekalan']['total_peserta'] ?? 0 }} peserta)</td><td>-</td><td>{{ $r['kegiatan_pembekalan']['kegiatan_selesai'] ?? 0 }} kegiatan</td></tr>
            <tr><td>Penegakan Disiplin PNS (PP 94/2021)</td><td>{{ $r['pns']['total_kasus'] ?? 0 }} kasus</td><td>Pembinaan: {{ $r['pns']['pembinaan_awal'] ?? 0 }}; Formal: {{ $r['pns']['proses_formal'] ?? 0 }}</td><td>{{ $r['pns']['pemulihan'] ?? 0 }} kasus</td></tr>
            <tr><td>Penegakan Disiplin PPPK (PP 49/2018)</td><td>{{ $r['pppk']['total_kasus'] ?? 0 }} kasus</td><td>Pembinaan: {{ $r['pppk']['pembinaan_awal'] ?? 0 }}; Formal: {{ $r['pppk']['proses_formal'] ?? 0 }}</td><td>{{ $r['pppk']['pemulihan'] ?? 0 }} kasus</td></tr>
            <tr><td>Konsultasi dan Pengaduan Rahasia</td><td>{{ $r['konsultasi_pengaduan']['total_tiket'] ?? 0 }} tiket</td><td>{{ $r['konsultasi_pengaduan']['proses'] ?? 0 }} tiket</td><td>{{ $r['konsultasi_pengaduan']['selesai'] ?? 0 }} tiket</td></tr>
        </tbody>
    </table>

    <h4>III. Daftar Pelaksanaan Kegiatan Pembekalan</h4>
    <table>
        <thead><tr><th style="width:14%;">Tanggal</th><th style="width:36%;">Tema / Kegiatan</th><th style="width:24%;">Pembina</th><th style="width:12%;">Peserta</th><th style="width:14%;">Status</th></tr></thead>
        <tbody>
            @forelse($kegiatans as $kg)
                <tr>
                    <td>{{ $kg->tanggal?->format('d/m/Y') }}</td>
                    <td>{{ $kg->judul }}</td>
                    <td>{{ $kg->pembina?->name ?? '-' }}</td>
                    <td style="text-align:center;">{{ $kg->pesertas_count }}</td>
                    <td>{{ strtoupper($kg->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada kegiatan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>IV. Daftar Kasus Disiplin</h4>
    <table>
        <thead><tr><th style="width:18%;">Register</th><th style="width:26%;">Nama Pegawai</th><th style="width:12%;">ASN</th><th style="width:24%;">Tahap</th><th style="width:20%;">Keputusan / Keterangan</th></tr></thead>
        <tbody>
            @forelse($kasusList as $ks)
                <tr>
                    <td>{{ $ks->nomor_register }}</td>
                    <td>{{ $ks->pegawai?->name ?? '-' }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $ks->jenis_asn)) }}</td>
                    <td>{{ $ks->status_label }}</td>
                    <td>{{ $ks->jenis_hukuman ?? 'Pembinaan / Proses' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada kasus disiplin pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h4>V. Penutup</h4>
    <p>Laporan ini disusun berdasarkan catatan kegiatan dan berkas pembuktian pada sistem administrasi kepegawaian dinas untuk digunakan sebagai bahan evaluasi dan pembinaan disiplin ASN.</p>

    <div class="ttd-right">
        Muaro Sijunjung, {{ ($laporan->disetujui_at ?? now())->locale('id')->translatedFormat('d F Y') }}<br>
        Kepala Dinas,<br>
        @if($laporan->disetujui_at)
            <div style="border:1px solid #000000; padding:4px; font-size:8.5pt; margin:8px 0;">
                Disetujui pada sistem tanggal {{ $laporan->disetujui_at->format('d/m/Y H:i') }} WIB
            </div>
        @else
            <br><br><br>
        @endif
        <strong><u>{{ $kadis?->name ?? ($pengaturan->nama_kepala_dinas ?? '....................') }}</u></strong><br>
        NIP. {{ $kadis?->nip ?? '....................' }}
    </div>
</body>
</html>
