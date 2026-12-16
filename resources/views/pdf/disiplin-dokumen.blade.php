<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; line-height: 1.45; }
        .kop { border-bottom: 3px double #111827; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .kop h2, .kop h3, .kop p { margin: 2px 0; }
        .judul { text-align: center; font-weight: bold; font-size: 13px; margin: 12px 0 4px; text-decoration: underline; }
        .nomor { text-align: center; font-size: 11px; margin-bottom: 14px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 3px 6px; vertical-align: top; }
        .box { border: 1px solid #d1d5db; padding: 10px; border-radius: 4px; margin-bottom: 12px; background: #f9fafb; }
        .ttd-grid { width: 100%; margin-top: 24px; border-collapse: collapse; }
        .ttd-grid td { width: 50%; text-align: center; vertical-align: top; padding: 8px; }
        .badge-ttd { display: inline-block; border: 1px solid #047857; color: #047857; padding: 4px 8px; font-size: 9px; margin: 6px 0; border-radius: 4px; }
        .footer-hash { margin-top: 20px; font-size: 9px; color: #6b7280; border-top: 1px dashed #d1d5db; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="kop">
        <h3>PEMERINTAH KABUPATEN SIJUNJUNG</h3>
        <h2>{{ strtoupper($pengaturan->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAHRAGA') }}</h2>
        <p>{{ $pengaturan->alamat_kantor ?? 'Kabupaten Sijunjung, Sumatera Barat' }}</p>
    </div>

    <div class="judul">{{ $judul }}</div>
    <div class="nomor">Nomor: {{ $dokumen->nomor_surat ?? $kasus->nomor_register }}</div>

    <div class="box">
        <strong>Dasar Hukum:</strong>
        @if($isPppk)
            Peraturan Pemerintah Nomor 49 Tahun 2018 tentang Manajemen Pegawai Pemerintah dengan Perjanjian Kerja (Pasal 51–52),
            dengan tata cara pemeriksaan dan pengenaan sanksi mengikuti ketentuan peraturan perundang-undangan disiplin PNS.
            <em>({{ $kasus->status_aturan_lokal }})</em>
        @else
            Undang-Undang Nomor 20 Tahun 2023 tentang Aparatur Sipil Negara, Peraturan Pemerintah Nomor 94 Tahun 2021 tentang Disiplin PNS,
            dan Peraturan BKN Nomor 6 Tahun 2022 tentang Peraturan Pelaksanaan PP Nomor 94 Tahun 2021.
        @endif
    </div>

    <table class="meta">
        <tr><td style="width: 30%;">Nomor Register Kasus</td><td style="width: 2%;">:</td><td>{{ $kasus->nomor_register }}</td></tr>
        <tr><td>Nama {{ $isPppk ? 'PPPK' : 'PNS' }}</td><td>:</td><td><strong>{{ $kasus->pegawai?->name }}</strong></td></tr>
        <tr><td>NIP / NI PPPK</td><td>:</td><td>{{ $kasus->pegawai?->nip ?? '-' }}</td></tr>
        <tr><td>Status Kepegawaian</td><td>:</td><td>{{ strtoupper(str_replace('_', ' ', $kasus->jenis_asn)) }}</td></tr>
        <tr><td>Jabatan / Unit Kerja</td><td>:</td><td>{{ $kasus->pegawai?->jabatan?->nama ?? '-' }} / {{ $kasus->bidang?->nama ?? '-' }}</td></tr>
        <tr><td>Tanggal Dugaan Diketahui</td><td>:</td><td>{{ $kasus->tanggal_dugaan_diketahui?->format('d/m/Y') }}</td></tr>
        <tr><td>Tanggal Surat / Proses</td><td>:</td><td>{{ $dokumen->tanggal_surat?->format('d/m/Y') ?? now()->format('d/m/Y') }}</td></tr>
    </table>

    <div class="box">
        <strong>Uraian / Hasil Tahap {{ strtoupper(str_replace('_', ' ', $dokumen->tahap)) }}:</strong><br>
        {!! nl2br(e($dokumen->isi_ringkas ?: $kasus->uraian_dugaan)) !!}
        @if($kasus->jenis_hukuman)
            <br><br><strong>Hukuman Disiplin:</strong> {{ $kasus->jenis_hukuman }} (Tingkat: {{ strtoupper((string) $kasus->tingkat_hukuman) }}, TMT: {{ $kasus->tmt_hukuman?->format('d/m/Y') ?? '-' }})
        @endif
        @if($dokumen->disposisi_pimpinan)
            <br><br><strong>Disposisi Pimpinan:</strong> {{ $dokumen->disposisi_pimpinan }}
        @endif
        @if($dokumen->arahan_lisan_pimpinan)
            <br><br><strong>Catatan Arahan Lisan:</strong> {{ $dokumen->arahan_lisan_pimpinan }} (Saksi: {{ $dokumen->saksi_arahan ?? '-' }})
        @endif
    </div>

    <table class="ttd-grid">
        <tr>
            <td>
                Pegawai Yang Bersangkutan,<br>
                @if($dokumen->penolakan_ttd_pegawai)
                    <div class="badge-ttd" style="border-color:#b91c1c;color:#b91c1c;">MENOLAK MENANDATANGANI — DOKUMEN TETAP SAH ({{ $dokumen->catatan_penolakan_ttd }})</div>
                @elseif($dokumen->disetujui_pegawai_at)
                    <div class="badge-ttd">Disetujui di SAKTI pada {{ $dokumen->disetujui_pegawai_at->format('d/m/Y H:i') }}</div>
                @else
                    <br><br><br>
                @endif
                <br><strong><u>{{ $kasus->pegawai?->name }}</u></strong><br>
                NIP/NI PPPK. {{ $kasus->pegawai?->nip ?? '-' }}
            </td>
            <td>
                Sijunjung, {{ $dokumen->tanggal_surat?->format('d/m/Y') ?? now()->format('d/m/Y') }}<br>
                Pejabat Pemeriksa / Pembina,<br>
                @if($dokumen->disetujui_pejabat_at)
                    <div class="badge-ttd">Disetujui di SAKTI oleh {{ $dokumen->pejabatPenyetuju?->name ?? $kasus->atasanLangsung?->name }}<br>{{ $dokumen->disetujui_pejabat_at->format('d/m/Y H:i') }}</div>
                @else
                    <br><br><br>
                @endif
                <br><strong><u>{{ $dokumen->pejabatPenyetuju?->name ?? $kasus->atasanLangsung?->name ?? '-' }}</u></strong><br>
                {{ $dokumen->pejabatPenyetuju?->jabatan?->nama ?? $kasus->atasanLangsung?->jabatan?->nama ?? '' }}
            </td>
        </tr>
    </table>

    <div class="footer-hash">
        Dokumen resmi dihasilkan oleh SAKTI. Hash Verifikasi: {{ $kasus->hash_dokumen }}
    </div>
</body>
</html>
