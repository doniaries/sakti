<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Dokumen SPJ - {{ $spj->nomor_pengajuan }}</title>
    <style>
        {{-- Pengaturan Ukuran Kertas Dinamis:
             1. Kwitansi: F4 Bagi 2 Landscape (215mm x 165mm)
             2. Surat Pesanan, NPD, dan Dokumen Lengkap: F4 Portrait (215mm x 330mm) --}} @if ($tipeDokumen === 'kwitansi')
            @page {
                size: 215mm 165mm landscape;
                margin: 0.5cm 0.8cm;
            }
        @else
            @page {
                size: 215mm 330mm portrait;
                margin: 1.2cm 1.5cm;
            }
        @endif

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .page {
            position: relative;
            box-sizing: border-box;
            width: 100%;
        }

        .page-break {
            page-break-after: always;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .font-bold {
            font-weight: bold;
        }

        .underline {
            text-decoration: underline;
        }

        /* Kop Surat Pesanan */
        .header-kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }

        .kop-logo-container {
            text-align: center;
            margin-bottom: 3px;
        }

        .kop-logo {
            height: 50px;
            width: auto;
            display: inline-block;
        }

        .header-kop h2 {
            margin: 0;
            font-size: 11pt;
            text-transform: uppercase;
            font-weight: bold;
            line-height: 1.2;
        }

        .header-kop h3 {
            margin: 1px 0 2px 0;
            font-size: 12pt;
            text-transform: uppercase;
            font-weight: bold;
            line-height: 1.2;
        }

        .header-kop p {
            margin: 0;
            font-size: 8pt;
            line-height: 1.2;
        }

        .doc-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            margin-top: 4px;
            margin-bottom: 2px;
        }

        .doc-subtitle {
            text-align: center;
            font-size: 9pt;
            margin-bottom: 8px;
        }

        table.meta-table {
            width: 100%;
            margin-bottom: 6px;
            font-size: 9pt;
            border-collapse: collapse;
        }

        table.meta-table td {
            padding: 1.5px 0;
            vertical-align: top;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 8px;
            font-size: 9pt;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000;
            padding: 4px 5px;
        }

        table.data-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }

        .signature-table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
            font-size: 9pt;
        }

        .signature-table td {
            vertical-align: top;
            text-align: center;
            padding: 0 4px;
        }

        .signature-space {
            height: 48px;
        }

        .ttd-img {
            max-height: 44px;
            max-width: 140px;
            margin: 2px auto;
            display: block;
        }

        /* QR Code Tracking Dokumen Kanan Atas - Menjorok ke Dalam (Aman dari margin fisik printer) */
        .qr-tracking-top-right {
            position: absolute;
            top: 8px;
            right: 14px;
            width: 52px;
            text-align: center;
            background: #ffffff;
            padding: 2px 2px 3px 2px;
            border: 0.8px solid #94a3b8;
            border-radius: 3px;
            z-index: 100;
        }

        .qr-tracking-top-right img {
            width: 44px;
            height: 44px;
            display: block;
            margin: 0 auto;
        }

        .qr-tracking-top-right .qr-title {
            font-size: 4.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 1px;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .qr-tracking-top-right .qr-desc {
            font-size: 3.8pt;
            color: #475569;
            line-height: 1.05;
        }

        /* Styling Khusus Kwitansi Sijunjung (F4 Bagi 2 Landscape: 215mm x 165mm) */
        .kwitansi-watermark-wrapper {
            position: absolute;
            top: 50px;
            left: 0;
            width: 100%;
            text-align: center;
            z-index: -100;
        }

        .kwitansi-watermark-img {
            width: 220px;
            opacity: 0.10;
        }

        .kwitansi-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 1px;
            margin: 1px 0 5px 0;
        }

        .box-uang-angka {
            border: 1.5px solid #000;
            padding: 2.5px 6px;
            font-weight: bold;
            font-size: 9pt;
            text-align: center;
            white-space: nowrap;
            display: block;
        }

        .box-uang-terbilang {
            border: 1.5px solid #000;
            padding: 2.5px 6px;
            font-weight: bold;
            font-size: 8pt;
            line-height: 1.2;
            text-align: left;
            display: block;
            width: 100%;
            box-sizing: border-box;
        }

        table.kwitansi-left-box {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
            line-height: 1.15;
        }

        table.kwitansi-left-box td {
            border: 1px solid #000;
            padding: 2.5px 3.5px;
            text-align: left;
            vertical-align: top;
        }

        /* Styling Khusus NPD Sijunjung (F4 Portrait) */
        .npd-outer-box {
            border: 1px solid #000;
            width: 100%;
            border-collapse: collapse;
        }

        .npd-header-cell {
            border-bottom: 1px solid #000;
            padding: 8px;
            text-align: center;
            font-weight: bold;
            font-size: 10pt;
            line-height: 1.35;
        }

        .npd-section-bar {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 3px;
            text-align: center;
            font-weight: bold;
            font-size: 9pt;
            background-color: #fafafa;
        }
    </style>

    @if (!empty($isPreview))
        {{-- Khusus Tampilan Layar Interaktif (Preview di Modal/Iframe) --}}
        <style>
            html {
                background-color: #525659;
                margin: 0;
                padding: 0;
                overflow-x: hidden;
            }

            body {
                background-color: #525659;
                margin: 0;
                padding: 14px 10px;
                box-sizing: border-box;
                display: block;
                width: 100%;
                overflow: visible;
            }

            .page {
                background-color: #ffffff;
                margin: 0 auto 24px auto;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.45);
                box-sizing: border-box;
                border-radius: 3px;
                position: relative;
                width: 100%;
                max-width: 780px;
            }

            .page-pesanan,
            .page-npd,
            .page-f4-portrait {
                width: 100%;
                max-width: 780px;
                min-height: auto;
                padding: 24px 32px;
                box-sizing: border-box;
            }

            .page-kwitansi {
                width: 100%;
                max-width: 780px;
                min-height: auto;
                padding: 18px 24px;
                box-sizing: border-box;
            }

            .kwitansi-watermark-wrapper {
                pointer-events: none !important;
                z-index: 1 !important;
            }

            .kwitansi-watermark-img {
                opacity: 0.10 !important;
            }

            @media print {

                html,
                body {
                    background-color: #ffffff !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    display: block !important;
                }

                .page {
                    box-shadow: none !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    width: 100% !important;
                    min-height: auto !important;
                }

                .page-pesanan,
                .page-npd,
                .page-f4-portrait {
                    width: 215mm !important;
                    min-height: 330mm !important;
                    padding: 0.8cm 1.2cm !important;
                }

                .page-kwitansi {
                    width: 215mm !important;
                    min-height: 165mm !important;
                    padding: 0.5cm 0.8cm !important;
                }

                .page-break {
                    page-break-after: always !important;
                }
            }
        </style>
    @endif
</head>

<body>
    @php
        $ttdPptk = $spj->getSpecimenTtdBase64('pptk');
        $ttdPpk = $spj->getSpecimenTtdBase64('ppk');
        $ttdPa = $spj->getSpecimenTtdBase64('pa');
        $ttdBendahara = $spj->getSpecimenTtdBase64('bendahara');

        $namaDinas = $pengaturan?->nama_dinas ?? 'DINAS PARIWISATA PEMUDA DAN OLAHRAGA KABUPATEN SIJUNJUNG';
        $alamatKantor = $pengaturan?->alamat_kantor ?? 'Jl. Prof. M. Yamin, SH, Muaro Sijunjung, Kabupaten Sijunjung';
        $teleponKantor = $pengaturan?->telepon ?? '(0754) 20054';
        $emailKantor = $pengaturan?->email ?? 'disparpora@sijunjung.go.id';
        $websiteKantor = $pengaturan?->website ?? 'parpora.sijunjung.go.id';

        $tahunAnggaran = date('Y', strtotime((string) $spj->tanggal_pengajuan));
        $firstDetail = $spj->details->first();
        $kodeRekeningUtama = $firstDetail?->kodeRekening?->kode_lengkap ?? '5.1.02.01.001.00024';
        $uraianRekeningUtama = $firstDetail?->kodeRekening?->uraian ?? 'Belanja Alat/Bahan untuk Kegiatan Kantor';
        $namaBarangRingkas = $spj->details->map(fn($d) => $d->masterBarang?->nama_barang)->filter()->implode(', ');

        $namaPptk = $spj->pptk?->name ?? ($spj->bidang?->kepala?->name ?? 'DESMAWATI, SE, M.Si');
        $nipPptk = $spj->pptk?->nip ?? ($spj->bidang?->kepala?->nip ?? '19691224 199503 2 002');
        $jabatanPptk = 'PPTK / Kepala ' . ($spj->bidang?->nama ?? 'Bidang');

        $namaPa = $spj->pa?->name ?? ($pengaturan?->nama_kepala_dinas ?? 'AFRINELDI, SH');
        $nipPa = $spj->pa?->nip ?? ($pengaturan?->kepala?->nip ?? '19720407 199202 1 002');

        $namaBendahara = $spj->bendahara?->name ?? 'WIWIRNA';
        $nipBendahara = $spj->bendahara?->nip ?? '19850723 200901 2 007';

        $subtotalPesanan = (float) $spj->total_nilai_rencana;
        $ppnPersen = (float) ($spj->ppn_persen ?? 0);
        $pph22Persen = (float) ($spj->pph22_persen ?? 0);
        $nilaiPpn = (float) ($spj->nilai_ppn ?: round($subtotalPesanan * ($ppnPersen / 100)));
        $nilaiPph22 = (float) ($spj->nilai_pph22 ?: round($subtotalPesanan * ($pph22Persen / 100)));
        $totalPajak = $nilaiPpn + $nilaiPph22;
        $totalSetelahPpn = $subtotalPesanan + $nilaiPpn;
        // Diterima Bersih Rekanan = Total Pesanan (Bruto) - Total Potongan Pajak = Subtotal DPP - Nilai PPh 22
        $nilaiBersih = max(0, $totalSetelahPpn - $totalPajak);
        $nominalKwitansi = $totalSetelahPpn > 0 ? $totalSetelahPpn : (float) $totalNominal;
        $terbilangKwitansi = \App\Services\Spj\SpjWorkflowService::terbilang((float) $nominalKwitansi);

        $tanggalBatasKirim = $spj->tanggal_batas_pengiriman
            ? \Carbon\Carbon::parse($spj->tanggal_batas_pengiriman)->translatedFormat('d F Y')
            : \Carbon\Carbon::parse($spj->tanggal_pengajuan)->addDays(7)->translatedFormat('d F Y');
        $metodeBayar = $spj->metode_pembayaran ?: 'Transfer Bank / Tempo 14 Hari setelah barang diterima';
        $rawBank = $spj->nama_bank ?: $spj->masterToko?->nama_bank;
        $namaBankToko = $rawBank instanceof \BackedEnum ? $rawBank->value : ($rawBank ?: null);

        $logoKabupatenPath = public_path('images/kabupaten-sijunjung.png');
        $logoKabupaten = !empty($isPreview)
            ? (file_exists($logoKabupatenPath) ? asset('images/kabupaten-sijunjung.png') : null)
            : (file_exists($logoKabupatenPath)
                ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoKabupatenPath))
                : null);

        $logoWatermarkPath = public_path('images/kabupaten-sijunjung-watermark.png');
        $logoWatermark = !empty($isPreview)
            ? (file_exists($logoWatermarkPath) ? asset('images/kabupaten-sijunjung-watermark.png') : $logoKabupaten)
            : (file_exists($logoWatermarkPath)
                ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoWatermarkPath))
                : ($logoKabupaten ?: null));

        $qrTracking = $spj->getQrTrackingBase64();
    @endphp

    {{-- ==================== HALAMAN 1: SURAT PESANAN BARANG (F4 PORTRAIT) ==================== --}}
    @if (in_array($tipeDokumen ?? 'semua', ['semua', 'pesanan'], true))
        @php
            $hasNpdInDoc = !in_array(
                $spj->status,
                ['draft', 'diajukan', 'menunggu_realisasi', 'menunggu_verifikasi_pptk', 'revisi_pptk'],
                true
            );
            $hasMorePagesAfterPesanan = ($tipeDokumen ?? 'semua') === 'semua' && ($spj->status !== 'ditolak' || $hasNpdInDoc);
        @endphp
        <div id="doc-pesanan" class="page page-pesanan {{ $hasMorePagesAfterPesanan ? 'page-break' : '' }}" style="font-size: 10.5pt; line-height: 1.45;">
            @if ($qrTracking)
                <div class="qr-tracking-top-right" style="top: 8px; right: 14px;">
                    <img src="{{ $qrTracking }}" alt="QR Tracking Dokumen">
                    <div class="qr-title">SCAN QR</div>
                </div>
            @endif

            <div class="header-kop" style="padding-left: 75px; padding-right: 75px;">
                @if ($logoKabupaten)
                    <div class="kop-logo-container">
                        <img src="{{ $logoKabupaten }}" class="kop-logo" alt="Logo Kabupaten Sijunjung">
                    </div>
                @endif
                <h2>PEMERINTAH KABUPATEN SIJUNJUNG</h2>
                <h3>{{ $namaDinas }}</h3>
                <p>{{ $alamatKantor }} | Telp: {{ $teleponKantor }} | Email: {{ $emailKantor }} | Web:
                    {{ $websiteKantor }}</p>
            </div>

            <div class="doc-title">SURAT PESANAN BARANG</div>
            <div class="doc-subtitle">
                <strong>Nomor:</strong> {{ $spj->nomor_surat_pesanan }}<br>
                <strong>Tanggal:</strong>
                {{ \Carbon\Carbon::parse($spj->tanggal_pengajuan)->translatedFormat('d F Y') }}
            </div>

            <div style="font-size: 9pt; margin-bottom: 8px; line-height: 1.35;">
                Kepada Yth.<br>
                <strong>{{ $spj->nama_toko ?: '[Nama Perusahaan/Toko Pemasok]' }}</strong><br>
                {{ $spj->alamat_toko ?: '[Alamat Pemasok]' }}<br>
                Up. <strong>{{ $spj->penerima_nama ?: '[Nama Kontak Person Pemasok]' }}</strong><br>
                {{ $spj->telepon_toko ?: '[Nomor Telepon Pemasok]' }}
            </div>

            <p style="font-size: 9pt; margin-top: 4px; margin-bottom: 4px; text-align: justify; line-height: 1.35;">
                Dengan hormat,<br>
                Merujuk pada penawaran harga yang telah disepakati sebelumnya, bersama surat ini kami bermaksud untuk
                memesan barang-barang dengan rincian sebagai berikut:
            </p>

            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">No.</th>
                        <th style="width: 31%;">Nama Barang / Spesifikasi</th>
                        <th style="width: 18%;">Keterangan</th>
                        <th style="width: 8%;">Jumlah</th>
                        <th style="width: 8%;">Satuan</th>
                        <th style="width: 15%;">Harga Satuan (Rp)</th>
                        <th style="width: 15%;">Total Harga (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($spj->details as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}.</td>
                            <td>
                                <strong>{{ $item->masterBarang?->nama_barang ?? '-' }}</strong>
                                @if ($item->masterBarang?->spesifikasi)
                                    <br><span
                                        style="font-size: 8pt; color: #333;">{{ $item->masterBarang->spesifikasi }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $item->keterangan ?: '-' }}
                            </td>
                            <td class="text-center">{{ $item->kuantitas }}</td>
                            <td class="text-center">{{ $item->masterBarang?->satuan?->nama ?? ($item->satuan ?? 'Unit') }}</td>
                            <td class="text-right">{{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right font-bold">Subtotal</td>
                        <td class="text-right font-bold">{{ number_format($subtotalPesanan, 0, ',', '.') }}</td>
                    </tr>
                    @if ($nilaiPpn > 0)
                        <tr>
                            <td colspan="6" class="text-right">
                                <strong>PPN
                                    ({{ rtrim(rtrim(number_format($ppnPersen, 2, ',', '.'), '0'), ',') }}%)</strong>
                            </td>
                            <td class="text-right">{{ number_format($nilaiPpn, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if ($nilaiPph22 > 0)
                        <tr>
                            <td colspan="6" class="text-right">
                                <strong>PPh Pasal 22
                                    ({{ rtrim(rtrim(number_format($pph22Persen, 2, ',', '.'), '0'), ',') }}%)</strong>
                            </td>
                            <td class="text-right">{{ number_format($nilaiPph22, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="6" class="text-right font-bold" style="background-color: #f2f2f2;">TOTAL PESANAN
                        </td>
                        <td class="text-right font-bold" style="background-color: #f2f2f2;">
                            {{ number_format($totalSetelahPpn, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>

            <p style="font-size: 9pt; margin-top: 10px; margin-bottom: 12px; line-height: 1.35;">
                Demikian surat pesanan ini kami sampaikan. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.
            </p>

            <table class="signature-table" style="margin-top: 14px;">
                <tr>
                    <td style="width: 50%;">
                        Mengetahui<br>
                        Pengguna Anggaran
                        <div class="signature-space">
                            @if ($ttdPa)
                                <img src="{{ $ttdPa }}" class="ttd-img" alt="TTD Pengguna Anggaran">
                            @endif
                        </div>
                        <strong><u>{{ $namaPa }}</u></strong><br>
                        <span style="font-size: 8pt;">NIP. {{ $nipPa }}</span>
                    </td>
                    <td style="width: 50%;">
                        Muaro Sijunjung,
                        {{ \Carbon\Carbon::parse($spj->tanggal_pengajuan)->translatedFormat('d F Y') }}<br>
                        PPTK
                        <div class="signature-space">
                            @if ($ttdPptk)
                                <img src="{{ $ttdPptk }}" class="ttd-img" alt="TTD PPTK">
                            @endif
                        </div>
                        <strong><u>{{ $namaPptk }}</u></strong><br>
                        <span style="font-size: 8pt;">NIP. {{ $nipPptk }}</span>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    @if (
        $spj->status !== 'ditolak' &&
            in_array($tipeDokumen ?? 'semua', ['semua', 'kwitansi'], true))
        {{-- ==================== HALAMAN KWITANSI (4 RANGKAP: KWITANSI I S.D. IV - F4 BAGI 2 LANDSCAPE) ==================== --}}
        @php
            $daftarKwitansi = ['KWITANSI', 'KWITANSI', 'KWITANSI', 'KWITANSI'];
            $hasNpdAfterKwitansi = ($tipeDokumen ?? 'semua') === 'semua'
                && !in_array(
                    $spj->status,
                    ['draft', 'diajukan', 'menunggu_realisasi', 'menunggu_verifikasi_pptk', 'revisi_pptk'],
                    true
                );
        @endphp

        @foreach ($daftarKwitansi as $indexKwitansi => $judulKwitansi)
            <div @if ($indexKwitansi === 0) id="doc-kwitansi" @endif class="page page-kwitansi {{ ($indexKwitansi < 3 || $hasNpdAfterKwitansi) ? 'page-break' : '' }}">
                @if ($qrTracking)
                    <div class="qr-tracking-top-right" style="top: 6px; right: 14px;">
                        <img src="{{ $qrTracking }}" alt="QR Tracking Dokumen">
                        <div class="qr-title">SCAN QR</div>
                    </div>
                @endif

                @if ($logoWatermark)
                    <div class="kwitansi-watermark-wrapper">
                        <img src="{{ $logoWatermark }}" class="kwitansi-watermark-img" alt="Watermark Sijunjung">
                    </div>
                @endif

                <table style="width: 100%; font-size: 8pt; margin-bottom: 2px;">
                    <tr>
                        <td style="width: 45%; vertical-align: top;">
                            PP.<br>
                            No. .........................................
                        </td>
                        <td style="width: 55%; text-align: right; vertical-align: top; padding-right: 74px;">
                            No. pada s.p.d.<br>
                            <strong>Kode Rek. {{ $kodeRekeningUtama }}</strong>
                        </td>
                    </tr>
                </table>

                <div class="kwitansi-title">{{ $judulKwitansi }}</div>

                <table class="meta-table" style="font-size: 8pt; margin-bottom: 4px; line-height: 1.25;">
                    <tr>
                        <td style="width: 20%; font-style: italic;">Sudah terima dari :</td>
                        <td style="width: 80%;">
                            Bendahara Pengeluaran {{ ucwords(strtolower($namaDinas)) }}
                            Kabupaten Sijunjung Tahun Anggaran {{ $tahunAnggaran }}
                        </td>
                    </tr>
                    <tr>
                        <td style="font-style: italic; padding-top: 3px; vertical-align: top;">Uang sejumlah Rp,</td>
                        <td style="padding-top: 3px; vertical-align: top;">
                            <table style="width: 100%; border-collapse: collapse; border: none; margin: 0; padding: 0;">
                                <tr>
                                    <td
                                        style="width: 1%; white-space: nowrap; border: none; padding: 0 6px 0 0; vertical-align: top;">
                                        <div class="box-uang-angka">
                                            {{ number_format((float) $nominalKwitansi, 0, ',', '.') }}</div>
                                    </td>
                                    <td style="border: none; padding: 0; vertical-align: top;">
                                        <div class="box-uang-terbilang">{{ ucwords(strtolower($terbilangKwitansi)) }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-style: italic; padding-top: 3px;">Sebab dari :</td>
                        <td style="padding-top: 3px; text-align: justify;">
                            Pembayaran Biaya Belanja {{ $namaBarangRingkas ?: $uraianRekeningUtama }}
                            @if ($spj->nama_toko)
                                pada {{ $spj->nama_toko }}{{ $spj->alamat_toko ? ' (' . $spj->alamat_toko . ')' : '' }}.
                            @endif
                            @if ($spj->penerima_identitas)
                                Dibayarkan secara Non tunai nomor rekening
                                {{ $spj->penerima_identitas }}{{ $namaBankToko ? ' (' . $namaBankToko . ')' : '' }}
                                an. {{ $spj->penerima_nama ?: '-' }} <span style="white-space: nowrap;">(Dokumen Terlampir).</span>
                            @else
                                an. {{ $spj->penerima_nama ?: '-' }} <span style="white-space: nowrap;">(Dokumen Terlampir).</span>
                            @endif
                            @if ($totalPajak > 0)
                                <br><span style="font-size: 7.5pt; font-weight: bold; color: #111;">[ Rincian Pajak: PPN
                                    {{ $ppnPersen }}% = Rp {{ number_format($nilaiPpn, 0, ',', '.') }} | PPh 22
                                    {{ $pph22Persen }}% = Rp {{ number_format($nilaiPph22, 0, ',', '.') }} | Diterima
                                    Bersih = Rp {{ number_format($nilaiBersih, 0, ',', '.') }} ]</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="font-style: italic; padding-top: 3px;">Untuk pekerjaan :</td>
                        <td style="padding-top: 3px;">
                            Kegiatan {{ $spj->kegiatan?->nama_kegiatan ?? '-' }} /
                            Sub Kegiatan {{ $spj->subKegiatan?->nama_sub_kegiatan ?? '-' }}
                        </td>
                    </tr>
                </table>

                <table
                    style="width: 100%; margin-top: 6px; border-collapse: collapse; font-size: 7.5pt; line-height: 1.2;">
                    <tr>
                        {{-- KOLOM KIRI: KOTAK INVENTARIS/PEMBUKUAN --}}
                        <td style="width: 34%; vertical-align: top; padding-right: 6px;">
                            <table class="kwitansi-left-box">
                                <tr>
                                    <td>
                                        Diterima<br>
                                        Dibayar
                                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                        Tgl.
                                        {{ $spj->tanggal_dicairkan ? \Carbon\Carbon::parse($spj->tanggal_dicairkan)->format('d/m/Y') : '..............' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        Dibukukan Tgl. ............................<br>
                                        No. Folio Buku Kas. {{ $spj->nomor_bku ?: '....................' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        Barang-barang yang dibeli ini telah diterima dalam keadaan baik dan telah
                                        dibukukan sebagai barang inventaris/stock dalam daftar inventaris/stock<br>
                                        No. .............. Tgl. .....................<br>
                                        Oleh ........................................
                                        <div style="height: 20px;"></div>
                                        <div class="text-center font-bold">Bendaharawan</div>
                                    </td>
                                </tr>
                            </table>
                        </td>

                        {{-- KOLOM TENGAH: SETUJU DIBAYAR (KPA) & LUNAS DIBAYAR (BENDAHARA) --}}
                        <td style="width: 34%; vertical-align: top; text-align: center; padding: 0 4px;">
                            <div>
                                Setuju dibayar,<br>
                                Kuasa Pengguna Anggaran
                                <div class="signature-space" style="height: 28px;">
                                    @if ($ttdPa)
                                        <img src="{{ $ttdPa }}" class="ttd-img" style="max-height: 26px;"
                                            alt="TTD KPA">
                                    @endif
                                </div>
                                <strong><u>{{ $namaPa }}</u></strong><br>
                                <span style="font-size: 7pt;">NIP. {{ $nipPa }}</span>
                            </div>

                            <div style="margin-top: 6px;">
                                Lunas dibayar,<br>
                                Bendahara Pengeluaran
                                <div class="signature-space" style="height: 28px;">
                                    @if ($ttdBendahara)
                                        <img src="{{ $ttdBendahara }}" class="ttd-img" style="max-height: 26px;"
                                            alt="TTD Bendahara">
                                    @endif
                                </div>
                                <strong><u>{{ $namaBendahara }}</u></strong><br>
                                <span style="font-size: 7pt;">NIP. {{ $nipBendahara }}</span>
                            </div>
                        </td>

                        {{-- KOLOM KANAN: YANG TERIMA (TOKO & PEMILIK TOKO) --}}
                        <td style="width: 32%; vertical-align: top; padding-left: 6px;">
                            <div>
                                Dibebankan pada<br>
                                Ma. Sijunjung,
                                {{ \Carbon\Carbon::parse($spj->tanggal_dicairkan ?: $spj->tanggal_pengajuan)->translatedFormat('d F Y') }}
                            </div>

                            <div style="margin-top: 8px; text-align: center;">
                                Lunas<br>
                                Yang terima
                                <div class="signature-space" style="height: 28px;"></div>
                            </div>

                            <table style="width: 100%; font-size: 7pt; border-collapse: collapse; margin-top: 2px;">
                                <tr>
                                    <td style="width: 38%; vertical-align: top; padding: 1px 0;">Nama terang</td>
                                    <td style="width: 5%; vertical-align: top; padding: 1px 0; text-align: center;">:
                                    </td>
                                    <td style="width: 57%; vertical-align: top; padding: 1px 0;" class="font-bold">
                                        {{ $spj->penerima_nama ?: '....................' }}</td>
                                </tr>
                                <tr>
                                    <td style="vertical-align: top; padding: 1px 0;">Alamat terang</td>
                                    <td style="vertical-align: top; padding: 1px 0; text-align: center;">:</td>
                                    <td style="vertical-align: top; padding: 1px 0; line-height: 1.2;">
                                        {{ $spj->alamat_toko ?: 'Muaro Sijunjung' }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        @endforeach

        {{-- ==================== HALAMAN BELAKANG KWITANSI (TTD PPTK - F4 BAGI 2 LANDSCAPE) ==================== --}}
        @php
            $hasMorePagesAfterKwitansi =
                ($tipeDokumen ?? 'semua') === 'semua' &&
                !in_array(
                    $spj->status,
                    ['draft', 'diajukan', 'menunggu_realisasi', 'menunggu_verifikasi_pptk', 'revisi_pptk'],
                    true,
                );
        @endphp
        <div class="page page-kwitansi {{ $hasMorePagesAfterKwitansi ? 'page-break' : '' }}">
            <div style="margin-top: 35px; text-align: center;">
                <div style="font-size: 9.5pt; font-weight: bold; margin-bottom: 4px;">PPTK</div>
                <div class="signature-space" style="height: 38px;">
                    @if ($ttdPptk)
                        <img src="{{ $ttdPptk }}" class="ttd-img" style="max-height: 34px;" alt="TTD PPTK">
                    @endif
                </div>
                <div style="font-size: 10pt; font-weight: bold; text-decoration: underline;">
                    {{ strtoupper($namaPptk) }}</div>
                <div style="font-size: 8.5pt; font-weight: bold;">NIP. {{ $nipPptk }}</div>
            </div>
        </div>
    @endif

    @if (
        !in_array(
            $spj->status,
            ['draft', 'diajukan', 'menunggu_realisasi', 'menunggu_verifikasi_pptk', 'revisi_pptk'],
            true) && in_array($tipeDokumen ?? 'semua', ['semua', 'npd'], true))
        {{-- ==================== HALAMAN 4: NOTA PENCAIRAN DANA / NPD (F4 PORTRAIT) ==================== --}}
        <div id="doc-npd" class="page page-npd" style="font-size: 10pt; line-height: 1.45;">
            @if ($qrTracking)
                <div class="qr-tracking-top-right" style="top: 8px; right: 14px;">
                    <img src="{{ $qrTracking }}" alt="QR Tracking Dokumen">
                    <div class="qr-title">SCAN QR</div>
                </div>
            @endif
            <table class="npd-outer-box">
                <tr>
                    <td class="npd-header-cell" style="padding-left: 80px; padding-right: 80px;">
                        KAB. SIJUNJUNG<br>
                        NOTA PENCAIRAN DANA (NPD)<br>
                        TAHUN ANGGARAN {{ $tahunAnggaran }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px;">
                        <table class="meta-table" style="font-size: 9pt; margin-bottom: 3px;">
                            <tr>
                                <td style="width: 22%;">Nomor</td>
                                <td style="width: 2%;">:</td>
                                <td style="width: 76%;">
                                    {{ $spj->nomor_pengajuan }}/NPD-NONPANJAR/{{ $pengaturan?->kode_instansi ?? '3.26.2.19.0.00.01.0000' }}/{{ $tahunAnggaran }}
                                </td>
                            </tr>
                            <tr>
                                <td>Tanggal</td>
                                <td>:</td>
                                <td>{{ \Carbon\Carbon::parse($spj->tanggal_pengajuan)->translatedFormat('d F Y') }}
                                </td>
                            </tr>
                            <tr>
                                <td>Jenis NPD</td>
                                <td>:</td>
                                <td>Non Panjar</td>
                            </tr>
                            <tr>
                                <td>Nama SKPD</td>
                                <td>:</td>
                                <td>{{ $pengaturan?->kode_instansi ?? '3.26.2.19.0.00.01.0000' }} -
                                    {{ strtoupper($namaDinas) }}</td>
                            </tr>
                            <tr>
                                <td>Unit Organisasi</td>
                                <td>:</td>
                                <td>{{ $pengaturan?->kode_instansi ?? '3.26.2.19.0.00.01.0000' }}
                                    {{ strtoupper($namaDinas) }}</td>
                            </tr>
                            <tr>
                                <td>Sub Unit Organisasi</td>
                                <td>:</td>
                                <td>{{ $pengaturan?->sub_unit_organisasi ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>Nama PPTK</td>
                                <td>:</td>
                                <td>{{ $namaPptk }}</td>
                            </tr>
                            <tr>
                                <td>Nomor DPA</td>
                                <td>:</td>
                                <td>DPPA/A.4/{{ $pengaturan?->kode_instansi ?? '3.26.2.19.0.00.01.0000' }}/001/{{ $tahunAnggaran }}
                                </td>
                            </tr>
                            <tr>
                                <td>Program</td>
                                <td>:</td>
                                <td>{{ $spj->kegiatan?->program ? $spj->kegiatan->program->kode_program . ' ' . $spj->kegiatan->program->nama_program : $spj->kegiatan?->nama_kegiatan ?? '-' }}
                                </td>
                            </tr>
                            <tr>
                                <td>Kegiatan</td>
                                <td>:</td>
                                <td>{{ $spj->kegiatan?->kode_kegiatan }} - {{ $spj->kegiatan?->nama_kegiatan }}</td>
                            </tr>
                            <tr>
                                <td>Sub Kegiatan</td>
                                <td>:</td>
                                <td>{{ $spj->subKegiatan?->kode_sub_kegiatan }} -
                                    {{ $spj->subKegiatan?->nama_sub_kegiatan }}</td>
                            </tr>
                            <tr>
                                <td>Keterangan</td>
                                <td>:</td>
                                <td>Pembayaran belanja {{ $namaBarangRingkas }} Pada {{ $spj->nama_toko ?: '-' }} an.
                                    {{ $spj->penerima_nama ?: '-' }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="npd-section-bar">RINCIAN BELANJA</td>
                </tr>
                <tr>
                    <td style="padding: 0;">
                        <table class="data-table" style="margin: 0; border: none;">
                            <thead>
                                <tr>
                                    <th style="width: 5%; border-left: none;">No</th>
                                    <th style="width: 19%;">Kode Rekening</th>
                                    <th style="width: 34%;">Uraian</th>
                                    <th style="width: 14%;">Anggaran</th>
                                    <th style="width: 14%;">Sisa Anggaran</th>
                                    <th style="width: 14%; border-right: none;">Rencana Penarikan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($spj->details as $idx => $d)
                                    @php
                                        $anggaranItem = (float) $d->subtotal;
                                        $realisasiItem = (float) ($d->subtotal_realisasi ?: $d->subtotal);
                                    @endphp
                                    <tr>
                                        <td class="text-center" style="border-left: none;">{{ $idx + 1 }}</td>
                                        <td>{{ $d->kodeRekening?->kode_lengkap ?? '-' }}</td>
                                        <td>{{ $d->kodeRekening?->uraian ?? '-' }} —
                                            {{ $d->masterBarang?->nama_barang ?? '-' }}</td>
                                        <td class="text-right">Rp{{ number_format($anggaranItem, 2, ',', '.') }}</td>
                                        <td class="text-right">Rp{{ number_format($anggaranItem, 2, ',', '.') }}</td>
                                        <td class="text-right" style="border-right: none;">
                                            Rp{{ number_format($realisasiItem, 2, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right font-bold" style="border-left: none;">Jumlah
                                        Bruto Pesanan</td>
                                    <td class="text-right font-bold">
                                        Rp{{ number_format((float) $totalSetelahPpn, 2, ',', '.') }}</td>
                                    <td class="text-right font-bold">
                                        Rp{{ number_format((float) $totalSetelahPpn, 2, ',', '.') }}</td>
                                    <td class="text-right font-bold" style="border-right: none;">
                                        Rp{{ number_format((float) $nominalKwitansi, 2, ',', '.') }}</td>
                                </tr>
                                @if ($totalPajak > 0)
                                    <tr>
                                        <td colspan="5" class="text-right font-bold" style="border-left: none;">
                                            Potongan Pajak (PPN {{ $ppnPersen }}% + PPh 22 {{ $pph22Persen }}%)
                                        </td>
                                        <td class="text-right font-bold" style="border-right: none; color: #b91c1c;">
                                            (Rp{{ number_format($totalPajak, 2, ',', '.') }})</td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="text-right font-bold"
                                            style="border-left: none; background-color: #f8fafc;">Jumlah Bersih yang
                                            Diterima Rekanan (Netto)</td>
                                        <td class="text-right font-bold"
                                            style="border-right: none; background-color: #f8fafc; color: #047857;">
                                            Rp{{ number_format($nilaiBersih, 2, ',', '.') }}</td>
                                    </tr>
                                @endif
                            </tfoot>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 16px 10px 20px 10px;">
                        <table class="signature-table" style="margin-top: 0;">
                            <tr>
                                <td style="width: 50%;">
                                    Disetujui Oleh,<br>
                                    <strong>PENGGUNA ANGGARAN/KUASA PENGGUNA ANGGARAN</strong>
                                    <div class="signature-space" style="height: 55px;">
                                        @if ($ttdPa)
                                            <img src="{{ $ttdPa }}" class="ttd-img" alt="TTD PA/KPA">
                                        @endif
                                    </div>
                                    <strong><u>{{ $namaPa }}</u></strong><br>
                                    {{ str_replace(' ', '', $nipPa) }}
                                </td>
                                <td style="width: 50%;">
                                    Disiapkan Oleh,<br>
                                    <strong>Pejabat Pelaksana Teknis Kegiatan</strong>
                                    <div class="signature-space" style="height: 55px;">
                                        @if ($ttdPptk)
                                            <img src="{{ $ttdPptk }}" class="ttd-img" alt="TTD PPTK">
                                        @endif
                                    </div>
                                    <strong><u>{{ $namaPptk }}</u></strong><br>
                                    {{ str_replace(' ', '', $nipPptk) }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    @endif

</body>

</html>
