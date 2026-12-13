<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SPJ Hibah - {{ $spj->nomor_spj }}</title>
    <style>
        @page { size: 215mm 330mm portrait; margin: 1cm 1.4cm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #000; margin: 0; padding: 16px; background: #e5e7eb; }
        .page { background: #fff; max-width: 780px; margin: 0 auto 18px; padding: 24px 28px; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
        .page-break { page-break-after: always; }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; }
        .kop h2 { margin: 0; font-size: 13pt; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 9pt; }
        .title { text-align: center; font-size: 12pt; font-weight: 700; text-decoration: underline; margin: 8px 0 12px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9.5pt; }
        table.meta td { padding: 3px 2px; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 9.5pt; }
        table.items th, table.items td { border: 1px solid #000; padding: 5px 6px; }
        table.items th { background: #f3f4f6; text-align: center; }
        .right { text-align: right; }
        .center { text-align: center; }
        .box-angka { display: inline-block; border: 1.5px solid #000; padding: 4px 12px; font-weight: 700; font-size: 11pt; min-width: 130px; text-align: right; }
        .box-terbilang { border: 1.5px solid #000; padding: 4px 10px; font-weight: 700; font-style: italic; font-size: 9.5pt; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 18px; text-align: center; font-size: 9.5pt; }
        table.ttd td { vertical-align: top; padding: 0 6px; }
        .ttd-space { height: 52px; }
        @media print { body { background: #fff; padding: 0; } .page { box-shadow: none; margin: 0; max-width: none; } }
    </style>
</head>
<body>
    @php
        $hibah = $spj->hibah;
        $penerima = $hibah?->penerimaHibah;
        $namaLembaga = $penerima?->nama_lembaga ?? 'Organisasi Penerima Hibah';
        $namaKetua = $spj->ketuaUser?->name ?? ($penerima?->nama_ketua ?? 'Ketua Organisasi');
        $namaBendahara = $spj->bendaharaUser?->name ?? ($penerima?->nama_bendahara ?? 'Bendahara Organisasi');
        $tglFormatted = $spj->tanggal_pengajuan ? $spj->tanggal_pengajuan->translatedFormat('d F Y') : now()->translatedFormat('d F Y');
        $nominal = (float) ($spj->total_nilai_realisasi ?: $spj->total_nilai_rencana);
        $terbilang = \App\Services\Spj\SpjWorkflowService::terbilang($nominal);
    @endphp

    @if (in_array($tipeDokumen ?? 'semua', ['semua', 'pesanan'], true))
        <div id="doc-pesanan" class="page {{ ($tipeDokumen ?? 'semua') === 'semua' ? 'page-break' : '' }}">
            <div class="kop">
                <h2>{{ $namaLembaga }}</h2>
                <p>{{ $penerima?->alamat ?? 'Kabupaten Sijunjung' }} | Penerima Hibah TA {{ $spj->tahun_anggaran }}</p>
            </div>

            <div class="title">NOTA PESANAN BARANG / JASA HIBAH</div>

            <table class="meta">
                <tr>
                    <td style="width: 140px;">Nomor SPJ</td>
                    <td style="width: 12px;">:</td>
                    <td><strong>{{ $spj->nomor_spj }}</strong></td>
                    <td style="width: 120px;">Tanggal</td>
                    <td style="width: 12px;">:</td>
                    <td>{{ $tglFormatted }}</td>
                </tr>
                <tr>
                    <td>Program Hibah</td>
                    <td>:</td>
                    <td colspan="4">{{ $hibah?->judul_usulan ?? '-' }}</td>
                </tr>
                @if ($spj->rincian)
                    <tr>
                        <td>Pos Anggaran</td>
                        <td>:</td>
                        <td colspan="4">{{ $spj->rincian->uraian }}</td>
                    </tr>
                @endif
                <tr>
                    <td>Kepada Yth.</td>
                    <td>:</td>
                    <td colspan="4"><strong>{{ $spj->nama_toko ?: '-' }}</strong> ({{ $spj->alamat_toko ?: '-' }})</td>
                </tr>
            </table>

            <table class="items">
                <thead>
                    <tr>
                        <th style="width: 36px;">No</th>
                        <th>Uraian Barang / Jasa</th>
                        <th style="width: 70px;">Qty</th>
                        <th style="width: 80px;">Satuan</th>
                        <th style="width: 115px;">Harga Satuan</th>
                        <th style="width: 125px;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($spj->details as $idx => $d)
                        <tr>
                            <td class="center">{{ $idx + 1 }}</td>
                            <td>{{ $d->nama_item_belanja }}</td>
                            <td class="center">{{ number_format((float) $d->kuantitas, 0, ',', '.') }}</td>
                            <td class="center">{{ $d->satuan }}</td>
                            <td class="right">Rp {{ number_format((float) $d->harga_satuan, 0, ',', '.') }}</td>
                            <td class="right">Rp {{ number_format((float) $d->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <th colspan="5" class="right">TOTAL PESANAN</th>
                        <th class="right">Rp {{ number_format($nominal, 0, ',', '.') }}</th>
                    </tr>
                </tbody>
            </table>

            <table class="ttd">
                <tr>
                    <td style="width: 50%;">
                        Mengetahui / Menyetujui,<br>
                        Ketua {{ $namaLembaga }}
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $namaKetua }}</strong>
                    </td>
                    <td style="width: 50%;">
                        Muaro Sijunjung, {{ $tglFormatted }}<br>
                        Bendahara {{ $namaLembaga }}
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $namaBendahara }}</strong>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    @if (in_array($tipeDokumen ?? 'semua', ['semua', 'kwitansi'], true))
        <div id="doc-kwitansi" class="page">
            <div style="display:flex; justify-content:space-between; font-size:9pt; margin-bottom:4px;">
                <div>No. Bukti Kas: <strong>{{ $spj->nomor_bukti_kas ?: '..................' }}</strong></div>
                <div style="text-align:right;">No. SPJ: <strong>{{ $spj->nomor_spj }}</strong></div>
            </div>

            <div class="title">KWITANSI</div>

            <table class="meta">
                <tr>
                    <td style="width: 145px; font-style: italic;">Sudah terima dari :</td>
                    <td>Bendahara {{ $namaLembaga }} Tahun Anggaran {{ $spj->tahun_anggaran }}</td>
                </tr>
                <tr>
                    <td style="font-style: italic; padding-top: 6px;">Uang sejumlah Rp,</td>
                    <td style="padding-top: 4px;">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td style="width:1%; white-space:nowrap; padding-right:8px;">
                                    <span class="box-angka">{{ number_format($nominal, 0, ',', '.') }}</span>
                                </td>
                                <td>
                                    <div class="box-terbilang">{{ ucwords(strtolower($terbilang)) }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="font-style: italic; padding-top: 6px;">Sebab dari :</td>
                    <td style="padding-top: 6px; text-align: justify;">
                        Pembayaran {{ $spj->details->pluck('nama_item_belanja')->implode(', ') }} pada {{ $spj->nama_toko ?: '-' }}.
                        @if ($spj->penerima_identitas)
                            Dibayarkan secara Non tunai nomor rekening {{ $spj->penerima_identitas }}{{ $spj->nama_bank ? ' (' . $spj->nama_bank . ')' : '' }} an. {{ $spj->penerima_nama ?: '-' }} <span style="white-space: nowrap;">(Dokumen Terlampir).</span>
                        @else
                            an. {{ $spj->penerima_nama ?: '-' }} <span style="white-space: nowrap;">(Dokumen Terlampir).</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="font-style: italic; padding-top: 6px;">Untuk kegiatan :</td>
                    <td style="padding-top: 6px;">{{ $hibah?->judul_usulan ?? '-' }} (NPHD: {{ $hibah?->nomor_nphd ?: '-' }})</td>
                </tr>
            </table>

            <table class="ttd">
                <tr>
                    <td style="width: 33.33%;">
                        Setuju dibayar,<br>
                        Ketua Organisasi
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $namaKetua }}</strong>
                    </td>
                    <td style="width: 33.33%;">
                        Lunas dibayar,<br>
                        Bendahara Organisasi
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $namaBendahara }}</strong>
                    </td>
                    <td style="width: 33.33%;">
                        Muaro Sijunjung, {{ $tglFormatted }}<br>
                        Yang Menerima
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $spj->penerima_nama ?: ($spj->nama_toko ?: '-') }}</strong>
                    </td>
                </tr>
            </table>
        </div>
    @endif
</body>
</html>
