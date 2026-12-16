<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        body { font-family: "DejaVu Serif", Times, serif; font-size: 11pt; color: #000000; line-height: 1.45; margin: 18px 24px; }
        .kop { border-bottom: 3px double #000000; padding-bottom: 6px; margin-bottom: 14px; text-align: center; }
        .kop h2, .kop h3, .kop p { margin: 1px 0; }
        .kop h3 { font-size: 12pt; font-weight: bold; }
        .kop h2 { font-size: 13pt; font-weight: bold; }
        .kop p { font-size: 9.5pt; }
        .judul { text-align: center; font-weight: bold; font-size: 11.5pt; margin: 12px 0 2px; text-decoration: underline; }
        .nomor { text-align: center; font-size: 10.5pt; margin-bottom: 14px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.meta td { padding: 2px 4px; vertical-align: top; }
        .isi { text-align: justify; margin: 10px 0 14px; }
        .ttd-grid { width: 100%; margin-top: 26px; border-collapse: collapse; }
        .ttd-grid td { width: 50%; text-align: center; vertical-align: top; padding: 6px; }
        .ttd-space { height: 52px; }
        .catatan-sah { border: 1px solid #000000; padding: 4px 6px; font-size: 9pt; margin: 8px 0; }
        .kode-verifikasi { margin-top: 22px; font-size: 8.5pt; border-top: 1px solid #000000; padding-top: 4px; }
    </style>
</head>
<body>
    @php
        $pegawai = $kasus->pegawai;
        $pejabat = $dokumen->pejabatPenyetuju ?? $kasus->atasanLangsung;
        $pangkatPegawai = $pegawai?->pangkat_golongan instanceof \BackedEnum ? $pegawai->pangkat_golongan->value : ($pegawai?->pangkat_golongan ?? '-');
        $pangkatPejabat = $pejabat?->pangkat_golongan instanceof \BackedEnum ? $pejabat->pangkat_golongan->value : ($pejabat?->pangkat_golongan ?? '-');
        $tanggalDoc = ($dokumen->tanggal_surat ?? now())->locale('id')->translatedFormat('d F Y');
    @endphp

    <div class="kop">
        <h3>PEMERINTAH KABUPATEN SIJUNJUNG</h3>
        <h2>{{ strtoupper($pengaturan->nama_dinas ?? 'DINAS PARIWISATA, PEMUDA DAN OLAHRAGA') }}</h2>
        <p>{{ $pengaturan->alamat_kantor ?? 'Muaro Sijunjung, Kabupaten Sijunjung, Sumatera Barat' }}</p>
    </div>

    <div class="judul">{{ $judul }}</div>
    <div class="nomor">Nomor: {{ $dokumen->nomor_surat ?? '-' }}</div>

    @if($dokumen->jenis_dokumen === 'keputusan_hukuman')
        <table class="meta">
            <tr>
                <td style="width:20%;"><strong>Menimbang</strong></td>
                <td style="width:3%;">:</td>
                <td>bahwa berdasarkan Berita Acara Pemeriksaan pada berkas register {{ $kasus->nomor_register }}, {{ $isPppk ? 'PPPK' : 'PNS' }} atas nama {{ $pegawai?->name ?? '....................' }}, NIP/NI PPPK {{ $pegawai?->nip ?? '....................' }}, terbukti melakukan pelanggaran disiplin berupa {{ $kasus->uraian_dugaan }}; sehingga perlu dijatuhi hukuman disiplin.</td>
            </tr>
            <tr>
                <td><strong>Mengingat</strong></td>
                <td>:</td>
                <td>
                    @if($isPppk)
                        1. Undang-Undang Nomor 20 Tahun 2023 tentang Aparatur Sipil Negara;<br>
                        2. Peraturan Pemerintah Nomor 49 Tahun 2018 tentang Manajemen Pegawai Pemerintah dengan Perjanjian Kerja (Pasal 51 dan Pasal 52);<br>
                        3. Peraturan BKN Nomor 6 Tahun 2022 sepanjang mengenai tata cara pemeriksaan dan penyampaian keputusan.<br>
                        <em>(Catatan sistem: {{ $kasus->status_aturan_lokal }})</em>
                    @else
                        1. Undang-Undang Nomor 20 Tahun 2023 tentang Aparatur Sipil Negara;<br>
                        2. Peraturan Pemerintah Nomor 94 Tahun 2021 tentang Disiplin Pegawai Negeri Sipil;<br>
                        3. Peraturan BKN Nomor 6 Tahun 2022 tentang Peraturan Pelaksanaan Peraturan Pemerintah Nomor 94 Tahun 2021.
                    @endif
                </td>
            </tr>
            <tr>
                <td colspan="3" style="text-align:center; padding: 10px 0 6px;"><strong>MEMUTUSKAN:</strong></td>
            </tr>
            <tr>
                <td><strong>Menetapkan</strong></td>
                <td>:</td>
                <td>
                    Menjatuhkan hukuman disiplin tingkat <strong>{{ strtoupper((string) ($kasus->tingkat_hukuman ?? '-')) }}</strong>
                    berupa <strong>{{ $kasus->jenis_hukuman ?? '....................' }}</strong>
                    kepada:<br>
                    Nama: {{ $pegawai?->name ?? '....................' }}<br>
                    NIP/NI PPPK: {{ $pegawai?->nip ?? '....................' }}<br>
                    Pangkat/Golongan: {{ $pangkatPegawai }}<br>
                    Jabatan: {{ $pegawai?->jabatan?->nama ?? '....................' }}<br>
                    Unit Kerja: {{ $kasus->bidang?->nama ?? '....................' }}<br>
                    Terhitung Mulai Tanggal (TMT): {{ $kasus->tmt_hukuman?->locale('id')->translatedFormat('d F Y') ?? '....................' }}.
                </td>
            </tr>
        </table>
    @else
        <table class="meta">
            <tr><td style="width:24%;">Nomor Register</td><td style="width:2%;">:</td><td>{{ $kasus->nomor_register }}</td></tr>
            <tr><td>Sifat / Hal</td><td>:</td><td>Rahasia / {{ ucwords(strtolower($judul)) }}</td></tr>
            <tr><td>Tanggal</td><td>:</td><td>{{ $tanggalDoc }}</td></tr>
        </table>

        <table class="meta">
            <tr><td style="width:24%;">Nama {{ $isPppk ? 'PPPK' : 'PNS' }}</td><td style="width:2%;">:</td><td><strong>{{ $pegawai?->name ?? '....................' }}</strong></td></tr>
            <tr><td>NIP / NI PPPK</td><td>:</td><td>{{ $pegawai?->nip ?? '....................' }}</td></tr>
            <tr><td>Pangkat / Golongan</td><td>:</td><td>{{ $pangkatPegawai }}</td></tr>
            <tr><td>Jabatan</td><td>:</td><td>{{ $pegawai?->jabatan?->nama ?? '....................' }}</td></tr>
            <tr><td>Unit Kerja</td><td>:</td><td>{{ $kasus->bidang?->nama ?? '....................' }}</td></tr>
            <tr><td>Dasar Hukum</td><td>:</td><td>{{ $isPppk ? 'PP Nomor 49 Tahun 2018 Pasal 51–52 (' . $kasus->status_aturan_lokal . ')' : 'PP Nomor 94 Tahun 2021 dan Peraturan BKN Nomor 6 Tahun 2022' }}</td></tr>
        </table>

        <div class="isi">
            <strong>Uraian Fakta dan Hasil Tahap {{ strtoupper(str_replace('_', ' ', $dokumen->tahap)) }}:</strong><br>
            {!! nl2br(e($dokumen->isi_ringkas ?: $kasus->uraian_dugaan)) !!}
            @if($kasus->tanggal_mulai_pelanggaran)
                <br>Periode pelanggaran tercatat: {{ $kasus->tanggal_mulai_pelanggaran->format('d/m/Y') }} s.d. {{ $kasus->tanggal_akhir_pelanggaran?->format('d/m/Y') ?? '-' }} ({{ $kasus->jumlah_hari_pelanggaran }} hari).
            @endif
            @if($dokumen->disposisi_pimpinan)
                <br><br><strong>Disposisi Pimpinan:</strong> {{ $dokumen->disposisi_pimpinan }}
            @endif
            @if($dokumen->arahan_lisan_pimpinan)
                <br><br><strong>Catatan Arahan Lisan:</strong> {{ $dokumen->arahan_lisan_pimpinan }} (Saksi: {{ $dokumen->saksi_arahan ?? '-' }}).
            @endif
        </div>
    @endif

    <table class="ttd-grid">
        <tr>
            <td>
                Pegawai Yang Bersangkutan,<br>
                @if($dokumen->penolakan_ttd_pegawai)
                    <div class="catatan-sah">Menolak menandatangani ({{ $dokumen->catatan_penolakan_ttd ?? 'dicatat oleh pemeriksa' }}). Dokumen tetap sah sesuai ketentuan.</div>
                @elseif($dokumen->disetujui_pegawai_at)
                    <div class="catatan-sah">Disetujui pada sistem tanggal {{ $dokumen->disetujui_pegawai_at->format('d/m/Y H:i') }} WIB</div>
                @else
                    <div class="ttd-space"></div>
                @endif
                <strong><u>{{ $pegawai?->name ?? '....................' }}</u></strong><br>
                {{ $pangkatPegawai }}<br>
                NIP/NI PPPK. {{ $pegawai?->nip ?? '....................' }}
            </td>
            <td>
                Muaro Sijunjung, {{ $tanggalDoc }}<br>
                {{ $pejabat?->jabatan?->nama ?? 'Atasan Langsung / Pejabat Pemeriksa' }},<br>
                @if($dokumen->disetujui_pejabat_at)
                    <div class="catatan-sah">Disetujui pada sistem tanggal {{ $dokumen->disetujui_pejabat_at->format('d/m/Y H:i') }} WIB</div>
                @else
                    <div class="ttd-space"></div>
                @endif
                <strong><u>{{ $pejabat?->name ?? '....................' }}</u></strong><br>
                {{ $pangkatPejabat }}<br>
                NIP. {{ $pejabat?->nip ?? '....................' }}
            </td>
        </tr>
    </table>

    <div class="kode-verifikasi">
        Arsip kedinasan {{ $pengaturan->nama_dinas ?? 'Dinas Pariwisata, Pemuda dan Olahraga Kabupaten Sijunjung' }} | Kode Verifikasi: {{ $kasus->hash_dokumen }}
    </div>
</body>
</html>
