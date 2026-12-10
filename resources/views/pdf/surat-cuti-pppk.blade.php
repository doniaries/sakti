<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Permintaan dan Pemberian Cuti PPPK (Lampiran II Perka BKN 7/2022)</title>
    <style>
        @page { margin: 14mm 15mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9.5px; color: #000; line-height: 1.3; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header-table td { border: none; padding: 0; vertical-align: top; font-size: 9px; }
        .title { text-align: center; font-weight: bold; font-size: 10.5px; margin: 6px 0 8px 0; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
        .sec-hdr { font-weight: bold; background-color: #f3f4f6; }
        .sign-box { height: 48px; }
        .footnote { font-size: 7.5px; margin-top: 4px; line-height: 1.25; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 52%; vertical-align: top;">
                @if (! empty($qrBase64))
                    <img src="{{ $qrBase64 }}" alt="QR" style="width: 62px; height: 62px;">
                @endif
            </td>
            <td style="width: 48%;">
                <div>LAMPIRAN II</div>
                <div>PERATURAN BADAN KEPEGAWAIAN NEGARA REPUBLIK INDONESIA</div>
                <div>NOMOR 7 TAHUN 2022</div>
                <div>TENTANG TATA CARA PEMBERIAN CUTI PEGAWAI PEMERINTAH DENGAN PERJANJIAN KERJA</div>
                <div style="margin-top: 6px;">Sijunjung, {{ ($izin->created_at ?? now())->translatedFormat('d F Y') }}</div>
                <div>Kepada</div>
                <div>Yth. {{ $pybmcInfo['jabatan'] ?? 'Pejabat yang Berwenang Memberikan Cuti' }}</div>
                <div>di -</div>
                <div style="padding-left: 16px;">Muaro Sijunjung</div>
            </td>
        </tr>
    </table>

    <div class="title">FORMULIR PERMINTAAN DAN PEMBERIAN CUTI PPPK</div>

    {{-- I. DATA PEGAWAI --}}
    <table>
        <tr><td colspan="4" class="sec-hdr">I. DATA PEGAWAI</td></tr>
        <tr>
            <td style="width: 16%;">Nama</td>
            <td style="width: 34%;">{{ $izin->user?->name ?? '-' }}</td>
            <td style="width: 16%;">NI PPPK</td>
            <td style="width: 34%;">{{ $izin->user?->nip ?? '-' }}</td>
        </tr>
        <tr>
            <td>Jabatan</td>
            <td>{{ $izin->user?->jabatan?->nama ?? '-' }}</td>
            <td>Masa Kerja</td>
            <td>{{ $saldo['masa_kerja_label'] ?? '-' }}</td>
        </tr>
        <tr>
            <td>Unit Kerja</td>
            <td colspan="3">{{ $izin->user?->bidang?->nama ? $izin->user->bidang->nama . ' - ' : '' }}{{ $instansi?->nama_dinas ?? 'Dinas Pariwisata, Pemuda dan Olahraga Kabupaten Sijunjung' }}</td>
        </tr>
    </table>

    {{-- II. JENIS CUTI YANG DIAMBIL (HANYA 4 JENIS SESUAI BKN 7/2022) --}}
    @php $kode = $izin->jenisIzin?->kode ?? ''; @endphp
    <table>
        <tr><td colspan="4" class="sec-hdr">II. JENIS CUTI YANG DIAMBIL **</td></tr>
        <tr>
            <td style="width: 38%;">1. Cuti Tahunan</td>
            <td style="width: 12%; text-align: center;">{{ $kode === 'cuti_tahunan' ? '√' : '' }}</td>
            <td style="width: 38%;">2. Cuti Sakit</td>
            <td style="width: 12%; text-align: center;">{{ $kode === 'cuti_sakit' || $izin->jenisIzin?->kategori === 'sakit' ? '√' : '' }}</td>
        </tr>
        <tr>
            <td>3. Cuti Melahirkan</td>
            <td style="text-align: center;">{{ $kode === 'cuti_melahirkan' ? '√' : '' }}</td>
            <td>4. Cuti Bersama</td>
            <td style="text-align: center;">{{ $kode === 'cuti_bersama' ? '√' : '' }}</td>
        </tr>
    </table>

    {{-- III. ALASAN CUTI --}}
    <table>
        <tr><td class="sec-hdr">III. ALASAN CUTI</td></tr>
        <tr>
            <td>
                {{ $izin->alasan ?? '-' }}
                @if ($izin->alasan_pengecualian_pppk)
                    <br><em>Pengecualian &lt; 1 Tahun: {{ \App\Services\CutiWorkflowService::PENGECUALIAN_PPPK_OPTIONS[$izin->alasan_pengecualian_pppk] ?? $izin->alasan_pengecualian_pppk }}</em>
                @endif
            </td>
        </tr>
    </table>

    {{-- IV. LAMANYA CUTI --}}
    <table>
        <tr><td colspan="6" class="sec-hdr">IV. LAMANYA CUTI</td></tr>
        <tr>
            <td style="width: 12%;">Selama</td>
            <td style="width: 22%;">{{ $izin->jumlah_hari }} Hari</td>
            <td style="width: 14%;">mulai tanggal</td>
            <td style="width: 20%;">{{ $izin->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
            <td style="width: 6%; text-align: center;">s/d</td>
            <td style="width: 26%;">{{ $izin->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
        </tr>
    </table>

    {{-- V. CATATAN CUTI PPPK --}}
    <table>
        <tr><td colspan="5" class="sec-hdr">V. CATATAN CUTI ***</td></tr>
        <tr>
            <td colspan="3" style="width: 50%;">1. CUTI TAHUNAN (Maks. Akumulasi: {{ $saldo['maks_akumulasi'] ?? 12 }} hr)</td>
            <td style="width: 35%;">2. CUTI SAKIT</td>
            <td style="width: 15%; text-align: center;">{{ $kode === 'cuti_sakit' ? $izin->jumlah_hari . ' hr' : '-' }}</td>
        </tr>
        <tr>
            <td style="width: 12%; text-align: center;">Tahun</td>
            <td style="width: 12%; text-align: center;">Sisa</td>
            <td style="width: 26%; text-align: center;">Keterangan</td>
            <td>3. CUTI MELAHIRKAN</td>
            <td style="text-align: center;">{{ $kode === 'cuti_melahirkan' ? ($izin->kelahiran_anak_ke ? 'Anak ke-' . $izin->kelahiran_anak_ke : $izin->jumlah_hari . ' hr') : '-' }}</td>
        </tr>
        <tr>
            <td style="text-align: center;">N-2</td>
            <td style="text-align: center;">{{ $saldo['n_2'] ?? 0 }}</td>
            <td></td>
            <td>4. CUTI BERSAMA</td>
            <td style="text-align: center;">{{ $kode === 'cuti_bersama' ? $izin->jumlah_hari . ' hr' : '-' }}</td>
        </tr>
        <tr>
            <td style="text-align: center;">N-1</td>
            <td style="text-align: center;">{{ $saldo['n_1'] ?? 0 }}</td>
            <td></td>
            <td colspan="2" rowspan="2">Perjanjian Kerja: {{ $izin->user?->tanggal_mulai_perjanjian?->format('d/m/Y') ?? '-' }} s/d {{ $izin->user?->tanggal_berakhir_perjanjian?->format('d/m/Y') ?? '-' }}</td>
        </tr>
        <tr>
            <td style="text-align: center;">N</td>
            <td style="text-align: center;">{{ $saldo['sisa'] ?? 0 }}</td>
            <td>Terpakai: {{ $saldo['terpakai'] ?? 0 }} hr</td>
        </tr>
    </table>

    {{-- VI. ALAMAT SELAMA MENJALANKAN CUTI --}}
    <table>
        <tr><td colspan="3" class="sec-hdr">VI. ALAMAT SELAMA MENJALANKAN CUTI</td></tr>
        <tr>
            <td style="width: 52%;" rowspan="2">{{ $izin->alamat_cuti ?: ($izin->user?->alamat ?? '-') }}</td>
            <td style="width: 14%;">TELP</td>
            <td style="width: 34%;">{{ $izin->telepon_cuti ?: ($izin->user?->no_hp ?? '-') }}</td>
        </tr>
        <tr>
            <td colspan="2" style="text-align: center;">
                <div>Hormat saya,</div>
                <div class="sign-box"></div>
                <div><strong>({{ $izin->user?->name ?? '-' }})</strong></div>
                <div>NI PPPK. {{ $izin->user?->nip ?? '-' }}</div>
            </td>
        </tr>
    </table>

    {{-- VII. PERTIMBANGAN ATASAN LANGSUNG --}}
    @php
        $pAtasan = $izin->pertimbangan_atasan;
        $atasan = $izin->atasanLangsung ?? $izin->user?->atasan;
    @endphp
    <table>
        <tr><td colspan="4" class="sec-hdr">VII. PERTIMBANGAN ATASAN LANGSUNG **</td></tr>
        <tr>
            <td style="width: 25%; text-align: center;">DISETUJUI {{ $pAtasan === 'disetujui' ? '(√)' : '' }}</td>
            <td style="width: 25%; text-align: center;">PERUBAHAN **** {{ $pAtasan === 'perubahan' ? '(√)' : '' }}</td>
            <td style="width: 25%; text-align: center;">DITANGGUHKAN **** {{ $pAtasan === 'ditangguhkan' ? '(√)' : '' }}</td>
            <td style="width: 25%; text-align: center;">TIDAK DISETUJUI **** {{ $pAtasan === 'tidak_disetujui' ? '(√)' : '' }}</td>
        </tr>
        <tr>
            <td colspan="2" style="width: 50%;">{{ $izin->alasan_pertimbangan_atasan ?? '' }}</td>
            <td colspan="2" style="width: 50%; text-align: center;">
                <div>{{ $atasan?->jabatan?->nama ?? 'Atasan Langsung' }}</div>
                <div class="sign-box"></div>
                <div><strong>({{ $atasan?->name ?? '...........................' }})</strong></div>
                <div>NIP. {{ $atasan?->nip ?? '-' }}</div>
            </td>
        </tr>
    </table>

    {{-- VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI --}}
    @php
        $kPybmc = $izin->keputusan_pybmc;
        $pybmcUser = $izin->pybmc ?? ($pybmcInfo['user'] ?? null);
    @endphp
    <table>
        <tr><td colspan="4" class="sec-hdr">VIII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI **</td></tr>
        <tr>
            <td style="width: 25%; text-align: center;">DISETUJUI {{ $kPybmc === 'disetujui' ? '(√)' : '' }}</td>
            <td style="width: 25%; text-align: center;">PERUBAHAN **** {{ $kPybmc === 'perubahan' ? '(√)' : '' }}</td>
            <td style="width: 25%; text-align: center;">DITANGGUHKAN **** {{ $kPybmc === 'ditangguhkan' ? '(√)' : '' }}</td>
            <td style="width: 25%; text-align: center;">TIDAK DISETUJUI **** {{ $kPybmc === 'tidak_disetujui' ? '(√)' : '' }}</td>
        </tr>
        <tr>
            <td colspan="2" style="width: 50%;">
                {{ $izin->alasan_keputusan_pybmc ?? '' }}
            </td>
            <td colspan="2" style="width: 50%; text-align: center;">
                <div>{{ $pybmcInfo['jabatan'] ?? 'Pejabat yang Berwenang Memberikan Cuti' }}</div>
                <div class="sign-box"></div>
                <div><strong>({{ $pybmcUser?->name ?? '...........................' }})</strong></div>
                <div>NIP. {{ $pybmcUser?->nip ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <div class="footnote">
        <div>Catatan:</div>
        <div>* Coret yang tidak perlu</div>
        <div>** Pilih salah satu dengan memberi tanda centang (√)</div>
        <div>*** Diisi oleh pejabat yang menangani bidang kepegawaian sebelum PPPK mengajukan cuti</div>
        <div>**** Diberi tanda centang dan alasannya</div>
    </div>
</body>
</html>
