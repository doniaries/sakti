{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    <Worksheet ss:Name="Rekap Triwulan">
        <Table>
            <Row>
                <Cell><Data ss:Type="String">Register</Data></Cell>
                <Cell><Data ss:Type="String">Nama Pegawai</Data></Cell>
                <Cell><Data ss:Type="String">NIP/NI PPPK</Data></Cell>
                <Cell><Data ss:Type="String">Jenis ASN</Data></Cell>
                <Cell><Data ss:Type="String">Bidang</Data></Cell>
                <Cell><Data ss:Type="String">Tahap Alur</Data></Cell>
                <Cell><Data ss:Type="String">Jenis Hukuman</Data></Cell>
            </Row>
            @foreach($kasusList as $ks)
            <Row>
                <Cell><Data ss:Type="String">{{ $ks->nomor_register }}</Data></Cell>
                <Cell><Data ss:Type="String">{{ $ks->pegawai?->name }}</Data></Cell>
                <Cell><Data ss:Type="String">{{ $ks->pegawai?->nip ?? '-' }}</Data></Cell>
                <Cell><Data ss:Type="String">{{ strtoupper($ks->jenis_asn) }}</Data></Cell>
                <Cell><Data ss:Type="String">{{ $ks->bidang?->nama ?? '-' }}</Data></Cell>
                <Cell><Data ss:Type="String">{{ $ks->status_label }}</Data></Cell>
                <Cell><Data ss:Type="String">{{ $ks->jenis_hukuman ?? '-' }}</Data></Cell>
            </Row>
            @endforeach
        </Table>
    </Worksheet>
</Workbook>
