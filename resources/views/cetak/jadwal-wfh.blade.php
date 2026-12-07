<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal ASN WFO dan WFH</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 28px 36px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: #0284c7; color: #fff; border-color: #0284c7; }
        .judul { text-align: center; margin-bottom: 14px; line-height: 1.35; }
        .judul h2 { font-size: 13px; margin: 0; font-weight: 700; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
        th, td { border: 1px solid #1f2937; padding: 4px 6px; vertical-align: middle; word-wrap: break-word; }
        th { background: #ffffff; font-weight: 700; text-align: center; text-transform: uppercase; padding: 6px 4px; }
        col.col-no { width: 32px; }
        col.col-nama { width: 33%; }
        col.col-jabatan { width: 33%; }
        col.col-wfo { width: 46px; }
        col.col-wfh { width: 46px; }
        col.col-ket { width: 70px; }
        td.center { text-align: center; }
        tr.bidang-row td { background: #d1d5db !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; font-weight: 700; text-transform: uppercase; padding: 5px 6px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { box-shadow: none; padding: 10px 14px; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn" onclick="window.close()">Tutup</button>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak</button>
    </div>

    @php
        $info = \App\Filament\Pages\JadwalWfhPage::getActiveFridayInfo();
        $tanggalJumat = $info['tanggal_label'];
        $activeGroup = $info['wfh_group'];

        $grouped = $allAsn->groupBy(function ($u) {
            if ($u->bidang?->nama) {
                return strtoupper($u->bidang->nama);
            }

            return 'SEKRETARIAT';
        });
        $kadis = $instansi?->kepala_id
            ? \App\Models\User::find($instansi->kepala_id)
            : \App\Models\User::whereHas('roles', fn ($q) => $q->whereIn('name', ['pa', 'kadis']))->first();
        $approval = \App\Models\JadwalWfhApproval::whereDate('tanggal_jumat', $info['tanggal_date'])->first();
    @endphp

    <div class="sheet">
        <div class="judul">
            <h2>JADWAL ASN YANG MELAKSANAKAN WFO DAN WFH</h2>
            <h2>{{ strtoupper($instansi?->nama_dinas ?? 'DINAS PARIWISATA PEMUDA DAN OLAHRAGA') }} KABUPATEN SIJUNJUNG</h2>
            <h2>TANGGAL {{ strtoupper($tanggalJumat) }}</h2>
        </div>

        <table>
            <colgroup>
                <col class="col-no"><col class="col-nama"><col class="col-jabatan"><col class="col-wfo"><col class="col-wfh"><col class="col-ket">
            </colgroup>
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NAMA</th>
                    <th>JABATAN</th>
                    <th>WFO</th>
                    <th>WFH</th>
                    <th>KET</th>
                </tr>
            </thead>
            <tbody>
                @php $nomorUrut = 0; @endphp
                @foreach ($grouped as $bidangNama => $users)
                    <tr class="bidang-row">
                        <td></td>
                        <td>{{ $bidangNama }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    @php
                        $sortedUsers = $users->sortBy(function ($u) use ($activeGroup) {
                            $isWfh = ! $u->isPejabatEselon() && strtoupper((string) $u->wfh_group) === $activeGroup;
                            $rank = $u->isPejabatEselon() ? 0 : ($u->isJf() ? 1 : 2);

                            return [$isWfh ? 1 : 0, $rank, $u->name];
                        })->values();
                    @endphp
                    @foreach ($sortedUsers as $idx => $u)
                        @php
                            $isWfh = ! $u->isPejabatEselon() && strtoupper((string) $u->wfh_group) === $activeGroup;
                        @endphp
                        <tr>
                            <td class="center">{{ ++$nomorUrut }}</td>
                            <td>{{ $u->name }}</td>
                            <td class="center">{{ $u->jabatan?->nama ?: '-' }}</td>
                            <td class="center">{{ $isWfh ? '' : '√' }}</td>
                            <td class="center" style="font-weight: 900; font-size: 13px;">{{ $isWfh ? '✔' : '' }}</td>
                            <td></td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        <div style="margin-top: 24px; display: flex; justify-content: flex-end; break-inside: avoid; page-break-inside: avoid;">
            <div style="width: 320px; text-align: center; font-size: 11.5px; line-height: 1.4;">
                <div>Muaro Sijunjung, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}</div>
                <div style="font-weight: 700; text-transform: uppercase;">
                    KEPALA {{ strtoupper($instansi?->nama_dinas ?? 'DINAS PARIWISATA PEMUDA DAN OLAHRAGA') }}
                </div>
                <div style="height: 64px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                    @if ($approval?->status === 'disetujui' && !empty($kadis?->ttd_path))
                        <img src="{{ asset('storage/' . $kadis->ttd_path) }}" alt="TTD Kepala Dinas" style="max-height: 60px; object-fit: contain;">
                    @endif
                </div>
                <div style="font-weight: 700; text-decoration: underline;">{{ $kadis?->name ?? ($instansi?->nama_kepala_dinas ?? 'AFRINELDI, SH') }}</div>
                <div>NIP. {{ $kadis?->nip ?? '-' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
