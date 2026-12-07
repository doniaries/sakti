<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal WFH Jumat Pegawai</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 32px 40px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; font-family: sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: #0284c7; color: #fff; border-color: #0284c7; }
        .kop { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; }
        .kop img { width: 68px; height: 68px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; line-height: 1.25; }
        .kop-pemkab { font-size: 14px; font-weight: 700; text-transform: uppercase; }
        .kop-dinas { font-size: 17px; font-weight: 700; text-transform: uppercase; }
        .kop-alamat { font-size: 11px; margin-top: 2px; }
        .judul { text-align: center; margin-bottom: 18px; }
        .judul h2 { font-size: 15px; margin: 0; text-transform: uppercase; text-decoration: underline; }
        .judul p { font-size: 12px; margin: 4px 0 0; color: #374151; }
        .group-title { font-size: 13px; font-weight: 700; margin: 16px 0 6px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; font-size: 11.5px; margin-bottom: 14px; table-layout: fixed; }
        th, td { border: 1px solid #1f2937; padding: 5px 7px; text-align: left; vertical-align: middle; word-wrap: break-word; }
        th { background: #f3f4f6; font-weight: 700; text-align: center; }
        col.col-no { width: 32px; }
        col.col-nama { width: 25%; }
        col.col-nip { width: 22%; }
        col.col-jabatan { width: 25%; }
        col.col-bidang { width: 17%; }
        col.col-status { width: 52px; }
        td.no, td.status { text-align: center; font-weight: 700; }
        td.nip { white-space: nowrap; font-size: 11px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { box-shadow: none; padding: 12px 16px; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn" onclick="window.close()">Tutup</button>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <img src="{{ asset('images/logo-kabupaten.png') }}" alt="Logo Kabupaten">
            <div class="kop-text">
                <div class="kop-pemkab">PEMERINTAH KABUPATEN SIJUNJUNG</div>
                <div class="kop-dinas">{{ $instansi?->nama_dinas ?? 'DINAS PARIWISATA PEMUDA DAN OLAHRAGA' }}</div>
                <div class="kop-alamat">
                    {{ $instansi?->alamat ?? '' }}
                </div>
            </div>
        </div>

        <div class="judul">
            <h2>Daftar Jadwal Work From Home (WFH) Jumat</h2>
            <p>Berlaku untuk JF &amp; Staf (50% WFH bergantian pada Jumat Minggu ke-2 dan ke-3)</p>
        </div>

        @php
            $startOfMonth = now('Asia/Jakarta')->startOfMonth();
            $firstFriday = $startOfMonth->isFriday()
                ? $startOfMonth->copy()
                : $startOfMonth->copy()->next(\Carbon\Carbon::FRIDAY);
            $jumatMinggu2 = $firstFriday->copy()->addWeek()->translatedFormat('d F Y');
            $jumatMinggu3 = $firstFriday->copy()->addWeeks(2)->translatedFormat('d F Y');
            $semuaPeserta = $grupA->concat($grupB)->sortBy('name')->values();
        @endphp

        <div class="group-title">Jumat Minggu ke-2 (Jumat, {{ $jumatMinggu2 }}) — WFH: Grup A | WFO: Grup B</div>
        <table>
            <colgroup>
                <col class="col-no"><col class="col-nama"><col class="col-nip"><col class="col-jabatan"><col class="col-bidang"><col class="col-status">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Pegawai</th>
                    <th>NIP</th>
                    <th>Jabatan</th>
                    <th>Bidang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($semuaPeserta as $i => $u)
                    <tr>
                        <td class="no">{{ $i + 1 }}</td>
                        <td>{{ $u->name }}</td>
                        <td class="nip">{{ $u->nip ?: '-' }}</td>
                        <td>{{ $u->jabatan?->nama ?: '-' }}</td>
                        <td>{{ $u->bidang?->nama ?: '-' }}</td>
                        <td class="status">{{ strtoupper((string) $u->wfh_group) === 'A' ? 'WFH' : 'WFO' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;">Belum ada pegawai yang diatur.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="group-title">Jumat Minggu ke-3 (Jumat, {{ $jumatMinggu3 }}) — WFH: Grup B | WFO: Grup A</div>
        <table>
            <colgroup>
                <col class="col-no"><col class="col-nama"><col class="col-nip"><col class="col-jabatan"><col class="col-bidang"><col class="col-status">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Pegawai</th>
                    <th>NIP</th>
                    <th>Jabatan</th>
                    <th>Bidang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($semuaPeserta as $i => $u)
                    <tr>
                        <td class="no">{{ $i + 1 }}</td>
                        <td>{{ $u->name }}</td>
                        <td class="nip">{{ $u->nip ?: '-' }}</td>
                        <td>{{ $u->jabatan?->nama ?: '-' }}</td>
                        <td>{{ $u->bidang?->nama ?: '-' }}</td>
                        <td class="status">{{ strtoupper((string) $u->wfh_group) === 'B' ? 'WFH' : 'WFO' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;">Belum ada pegawai yang diatur.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
