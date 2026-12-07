<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>LPJ Hibah {{ $lpj->nomor_lpj }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; font-size: 11.5px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 28px 36px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: #0284c7; color: #fff; border-color: #0284c7; }
        .judul { text-align: center; margin-bottom: 16px; }
        .judul h2 { margin: 0; font-size: 14px; text-transform: uppercase; }
        table.lpj { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.lpj th, table.lpj td { border: 1px solid #1f2937; padding: 5px 6px; }
        table.lpj th { background: #f3f4f6; text-align: center; }
        .right { text-align: right; }
        .center { text-align: center; }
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
            <h2>LAPORAN PERTANGGUNGJAWABAN (LPJ) BELANJA HIBAH</h2>
            <div>Nomor: {{ $lpj->nomor_lpj }}</div>
        </div>
        <p><strong>Penerima:</strong> {{ $lpj->hibah?->penerimaHibah?->nama_lembaga }} | <strong>Periode:</strong> {{ $lpj->periode ?? '-' }}</p>

        <table class="lpj">
            <thead>
                <tr>
                    <th style="width:30px;">No</th>
                    <th>Item Belanja</th>
                    <th style="width:60px;">Vol</th>
                    <th style="width:70px;">Satuan</th>
                    <th style="width:105px;">Harga Realisasi</th>
                    <th style="width:115px;">Subtotal</th>
                    <th style="width:100px;">No. Bukti</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lpj->details as $idx => $d)
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td>{{ $d->nama_item_belanja }}</td>
                        <td class="right">{{ number_format((float) $d->kuantitas_realisasi, 0, ',', '.') }}</td>
                        <td class="center">{{ $d->satuan }}</td>
                        <td class="right">Rp {{ number_format((float) $d->harga_realisasi, 0, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format((float) $d->subtotal_realisasi, 0, ',', '.') }}</td>
                        <td class="center">{{ $d->nomor_bukti }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="5" class="right"><strong>Total Realisasi LPJ</strong></td>
                    <td class="right"><strong>Rp {{ number_format((float) $lpj->total_nilai_realisasi, 0, ',', '.') }}</strong></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
