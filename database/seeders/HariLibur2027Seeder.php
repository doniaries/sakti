<?php

namespace Database\Seeders;

use App\Models\HariLibur;
use Illuminate\Database\Seeder;

class HariLibur2027Seeder extends Seeder
{
    public function run(): void
    {
        $sumber = 'manual';
        $keterangan = 'Berdasarkan Surat Edaran Bupati Sijunjung Nomor 800/548/BKPSDM-2026 tanggal 22 Desember 2026 (SKB 3 Menteri).';

        $items = [
            // A. Hari Libur Nasional Tahun 2027
            ['tanggal' => '2027-01-01', 'nama' => 'Tahun Baru 2027 Masehi', 'jenis' => 'nasional'],
            ['tanggal' => '2027-01-05', 'nama' => 'Isra Mikraj Nabi Muhammad SAW 1448 Hijriah', 'jenis' => 'nasional'],
            ['tanggal' => '2027-02-06', 'nama' => 'Tahun Baru Imlek 2578 Kongzili', 'jenis' => 'nasional'],
            ['tanggal' => '2027-03-08', 'nama' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)', 'jenis' => 'nasional'],
            ['tanggal' => '2027-03-10', 'nama' => 'Idul Fitri 1448 Hijriah', 'jenis' => 'nasional'],
            ['tanggal' => '2027-03-11', 'nama' => 'Idul Fitri 1448 Hijriah', 'jenis' => 'nasional'],
            ['tanggal' => '2027-03-26', 'nama' => 'Wafat Yesus Kristus', 'jenis' => 'nasional'],
            ['tanggal' => '2027-03-28', 'nama' => 'Kebangkitan Yesus Kristus (Paskah)', 'jenis' => 'nasional'],
            ['tanggal' => '2027-05-01', 'nama' => 'Hari Buruh Internasional', 'jenis' => 'nasional'],
            ['tanggal' => '2027-05-06', 'nama' => 'Kenaikan Yesus Kristus', 'jenis' => 'nasional'],
            ['tanggal' => '2027-05-17', 'nama' => 'Idul Adha 1448 Hijriah', 'jenis' => 'nasional'],
            ['tanggal' => '2027-05-20', 'nama' => 'Hari Raya Waisak 2571 BE', 'jenis' => 'nasional'],
            ['tanggal' => '2027-06-01', 'nama' => 'Hari Lahir Pancasila', 'jenis' => 'nasional'],
            ['tanggal' => '2027-06-06', 'nama' => '1 Muharam Tahun Baru Islam 1448 Hijriah', 'jenis' => 'nasional'],
            ['tanggal' => '2027-08-15', 'nama' => 'Maulid Nabi Muhammad SAW', 'jenis' => 'nasional'],
            ['tanggal' => '2027-08-17', 'nama' => 'Proklamasi Kemerdekaan', 'jenis' => 'nasional'],
            ['tanggal' => '2027-12-25', 'nama' => 'Kelahiran Yesus Kristus', 'jenis' => 'nasional'],
            ['tanggal' => '2027-12-26', 'nama' => 'Isra Mikraj Nabi Muhammad SAW 1449 Hijriah', 'jenis' => 'nasional'],

            // B. Cuti Bersama Tahun 2027
            ['tanggal' => '2027-02-05', 'nama' => 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili', 'jenis' => 'cuti_bersama'],
            ['tanggal' => '2027-03-09', 'nama' => 'Cuti Bersama Idul Fitri 1448 Hijriah', 'jenis' => 'cuti_bersama'],
            ['tanggal' => '2027-03-12', 'nama' => 'Cuti Bersama Idul Fitri 1448 Hijriah', 'jenis' => 'cuti_bersama'],
            ['tanggal' => '2027-03-15', 'nama' => 'Cuti Bersama Idul Fitri 1448 Hijriah', 'jenis' => 'cuti_bersama'],
            ['tanggal' => '2027-03-25', 'nama' => 'Cuti Bersama Wafat Yesus Kristus', 'jenis' => 'cuti_bersama'],
            ['tanggal' => '2027-05-18', 'nama' => 'Cuti Bersama Idul Adha 1448 Hijriah', 'jenis' => 'cuti_bersama'],
            ['tanggal' => '2027-05-19', 'nama' => 'Cuti Bersama Hari Raya Waisak 2571', 'jenis' => 'cuti_bersama'],
            ['tanggal' => '2027-12-24', 'nama' => 'Cuti Bersama Kelahiran Yesus Kristus', 'jenis' => 'cuti_bersama'],
        ];

        foreach ($items as $item) {
            HariLibur::updateOrCreate(
                ['tanggal' => $item['tanggal']],
                [
                    'nama' => $item['nama'],
                    'jenis' => $item['jenis'],
                    'sumber' => $sumber,
                    'keterangan' => $keterangan,
                    'is_aktif' => true,
                ]
            );
        }
    }
}
