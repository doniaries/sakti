<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>DPA Organisasi Penerima Hibah</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; font-size: 11.5px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 28px 36px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: #0284c7; color: #fff; border-color: #0284c7; }
        .judul { text-align: center; margin-bottom: 16px; }
        .judul h2 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .meta { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .meta td { padding: 3px 4px; }
        table.dpa { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.dpa th, table.dpa td { border: 1px solid #1f2937; padding: 5px 6px; }
        table.dpa th { background: #f3f4f6; text-align: center; }
        .right { text-align: right; }
        .center { text-align: center; }
        .keg-header { background: #e5e7eb; font-weight: 700; }
        @media print { body { background: #fff; padding: 0; } .toolbar { display: none; } .sheet { box-shadow: none; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn" onclick="window.close()">Tutup</button>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak</button>
    </div>
    <div class="sheet">
        <div class="judul">
            <h2>DOKUMEN PELAKSANAAN ANGGARAN (DPA) ORGANISASI PENERIMA HIBAH</h2>
            <div>TAHUN ANGGARAN {{ $hibah->tahun_anggaran }}</div>
        </div>
        <table class="meta">
            <tr><td style="width:160px;">Nama Organisasi</td><td>: <strong>{{ $hibah->penerimaHibah?->nama_lembaga }}</strong></td></tr>
            <tr><td>Judul Hibah</td><td>: {{ $hibah->judul_usulan }}</td></tr>
            <tr><td>Nomor DPA Organisasi</td><td>: {{ $hibah->nomor_dpa_organisasi ?? '-' }}</td></tr>
        </table>

        @foreach ($hibah->kegiatans as $kIdx => $keg)
            <table class="dpa">
                <thead>
                    <tr class="keg-header">
                        <td colspan="7">
                            Kegiatan {{ $kIdx + 1 }}: {{ $keg->nama_kegiatan }}
                            @if ($keg->output_kegiatan) | Output: {{ $keg->output_kegiatan }} @endif
                        </td>
                    </tr>
                    <tr>
                        <th style="width:30px;">No</th>
                        <th>Item / Komponen Belanja</th>
                        <th>Spesifikasi</th>
                        <th style="width:60px;">Vol</th>
                        <th style="width:70px;">Satuan</th>
                        <th style="width:105px;">Harga Satuan</th>
                        <th style="width:115px;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($keg->rincians as $rIdx => $r)
                        <tr>
                            <td class="center">{{ $rIdx + 1 }}</td>
                            <td>{{ $r->uraian }}</td>
                            <td>{{ $r->spesifikasi }}</td>
                            <td class="right">{{ number_format((float) $r->volume, 0, ',', '.') }}</td>
                            <td class="center">{{ $r->satuan }}</td>
                            <td class="right">Rp {{ number_format((float) $r->harga_satuan, 0, ',', '.') }}</td>
                            <td class="right">Rp {{ number_format((float) $r->jumlah, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="6" class="right"><strong>Subtotal Kegiatan {{ $kIdx + 1 }}</strong></td>
                        <td class="right"><strong>Rp {{ number_format((float) $keg->total_rincian, 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>
        @endforeach

        <div style="text-align: right; font-size: 13px; font-weight: 700; margin-top: 8px;">
            TOTAL DPA HIBAH: Rp {{ number_format((float) $hibah->total_usulan, 0, ',', '.') }}
        </div>
    </div>
</body>
</html>
