<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Hibah - {{ $hibah->nomor_sk_penetapan ?: ($hibah->nomor_dpa_organisasi ?: ('HIBAH-' . $hibah->id)) }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; font-size: 11.5px; }
        .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: #0284c7; color: #fff; border-color: #0284c7; }
        .sheet { max-width: 820px; margin: 0 auto 20px; background: #fff; padding: 24px 32px; box-shadow: 0 2px 8px rgba(0,0,0,.08); page-break-after: always; }
        .sheet:last-child { page-break-after: auto; }
        .title { text-align: center; font-size: 15px; font-weight: 700; text-decoration: underline; margin: 6px 0 14px; letter-spacing: 1px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 4px 2px; vertical-align: top; }
        .box-angka { display: inline-block; border: 1.5px solid #111; padding: 4px 14px; font-weight: 700; font-size: 13px; min-width: 140px; text-align: right; }
        .box-terbilang { border: 1.5px solid #111; padding: 4px 10px; font-weight: 700; font-style: italic; font-size: 11.5px; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 18px; text-align: center; }
        table.ttd td { width: 33.33%; vertical-align: top; padding: 0 6px; }
        .ttd-space { height: 54px; }
        @media print { body { background: #fff; padding: 0; } .toolbar { display: none; } .sheet { box-shadow: none; margin: 0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn" onclick="window.close()">Tutup</button>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Kwitansi Hibah</button>
    </div>

    @php
        $namaDinas = $instansi?->nama_instansi ?: 'Dinas Pariwisata Pemuda dan Olahraga Kabupaten Sijunjung';
        $penerima = $hibah->penerimaHibah;
        $paUser = \App\Models\User::where('name', 'like', '%AFRINELDI%')->first() ?? \App\Models\User::role('pa')->first();
        $bendaharaUser = \App\Models\User::where('name', 'like', '%WIWIRNA%')->first() ?? \App\Models\User::role('bendahara')->first();
    @endphp

    @forelse ($hibah->pencairans as $pencairan)
        @php
            $terbilang = \App\Services\Spj\SpjWorkflowService::terbilang((float) $pencairan->jumlah);
            $tgl = $pencairan->tanggal ? \Carbon\Carbon::parse($pencairan->tanggal)->translatedFormat('d F Y') : now()->translatedFormat('d F Y');
        @endphp
        <div class="sheet">
            <div style="display:flex; justify-content:space-between; font-size:10.5px;">
                <div>No. DPA Org: <strong>{{ $hibah->nomor_dpa_organisasi ?: ('HIBAH-' . $hibah->id) }}</strong></div>
                <div style="text-align:right;">
                    Termin Ke-{{ $pencairan->termin_ke }}<br>
                    <strong>NPHD: {{ $hibah->nomor_nphd ?: '-' }}</strong>
                </div>
            </div>

            <div class="title">KWITANSI PENCAIRAN HIBAH</div>

            <table class="meta">
                <tr>
                    <td style="width: 165px; font-style: italic;">Sudah terima dari :</td>
                    <td>Bendahara Pengeluaran {{ $namaDinas }} Tahun Anggaran {{ $hibah->tahun_anggaran }}</td>
                </tr>
                <tr>
                    <td style="font-style: italic; padding-top: 8px;">Uang sejumlah Rp,</td>
                    <td style="padding-top: 6px;">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td style="width:1%; white-space:nowrap; padding-right:8px;">
                                    <span class="box-angka">{{ number_format((float) $pencairan->jumlah, 0, ',', '.') }}</span>
                                </td>
                                <td>
                                    <div class="box-terbilang">{{ ucwords(strtolower($terbilang)) }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="font-style: italic; padding-top: 8px;">Sebab dari :</td>
                    <td style="padding-top: 8px; text-align: justify;">
                        Pembayaran Belanja Hibah Uang Termin ke-{{ $pencairan->termin_ke }} kepada
                        <strong>{{ $penerima?->nama_lembaga ?? '-' }}</strong>
                        sesuai SK Nomor {{ $hibah->nomor_sk_penetapan ?: '-' }} dan NPHD Nomor {{ $hibah->nomor_nphd ?: '-' }}.
                        @if ($penerima?->nomor_rekening)
                            Dibayarkan ke Rekening {{ $penerima->nama_bank ? $penerima->nama_bank . ' ' : '' }}{{ $penerima->nomor_rekening }}.
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="font-style: italic; padding-top: 6px;">Untuk kegiatan :</td>
                    <td style="padding-top: 6px;">{{ $hibah->judul_usulan }} (Tahun Anggaran {{ $hibah->tahun_anggaran }})</td>
                </tr>
            </table>

            <table class="ttd">
                <tr>
                    <td>
                        Setuju dibayar,<br>
                        Pengguna Anggaran
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $paUser?->name ?? 'Afrineldi, SH' }}</strong><br>
                        NIP. {{ $paUser?->nip ?? '-' }}
                    </td>
                    <td>
                        Lunas dibayar,<br>
                        Bendahara Pengeluaran
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $bendaharaUser?->name ?? 'Wiwirna' }}</strong><br>
                        NIP. {{ $bendaharaUser?->nip ?? '-' }}
                    </td>
                    <td>
                        Muaro Sijunjung, {{ $tgl }}<br>
                        Yang Menerima ({{ $penerima?->nama_lembaga ?? 'Penerima Hibah' }})
                        <div class="ttd-space"></div>
                        <strong style="text-decoration: underline;">{{ $penerima?->nama_ketua ?? '-' }}</strong><br>
                        Ketua Lembaga
                    </td>
                </tr>
            </table>
        </div>
    @empty
        <div class="sheet" style="text-align:center; padding:40px;">
            Belum ada data pencairan termin untuk Hibah ini.
        </div>
    @endforelse
</body>
</html>
