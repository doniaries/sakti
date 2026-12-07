<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Hibah;
use App\Models\HibahKegiatan;
use App\Models\HibahRincian;
use App\Models\MasterBarang;
use App\Models\PenerimaHibah;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class HibahSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(['name' => 'penerima_hibah', 'guard_name' => 'web']);

        $user = User::firstOrCreate(
            ['email' => 'geopark@sijunjung.go.id'],
            [
                'name' => 'Bendahara BP Geopark Silokek',
                'password' => Hash::make('password'),
                'aktif' => true,
            ]
        );
        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        $penerima = PenerimaHibah::firstOrCreate(
            ['nama_lembaga' => 'BP Geopark Ranah Minang Silokek'],
            [
                'jenis_penerima' => 'lembaga',
                'nama_ketua' => 'Ketua BP Geopark Silokek',
                'nama_bendahara' => 'Bendahara BP Geopark Silokek',
                'nama_bank' => 'Bank Nagari',
                'nomor_rekening' => '2100.0101.000123-4',
                'user_id' => $user->id,
                'aktif' => true,
            ]
        );

        $lembagaTambahan = [
            ['KONI Kabupaten Sijunjung', 'koni@sijunjung.go.id', 'Bendahara KONI Sijunjung', 'Ketua KONI Sijunjung', '2100.0101.000201-1'],
            ['PMI Kabupaten Sijunjung', 'pmi@sijunjung.go.id', 'Bendahara PMI Sijunjung', 'Ketua PMI Sijunjung', '2100.0101.000202-2'],
            ['Kwarcab Gerakan Pramuka Sijunjung', 'pramuka@sijunjung.go.id', 'Bendahara Pramuka Sijunjung', 'Ketua Kwarcab Pramuka Sijunjung', '2100.0101.000203-3'],
        ];

        foreach ($lembagaTambahan as [$namaLembaga, $email, $namaBendahara, $namaKetua, $noRek]) {
            $akun = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $namaBendahara,
                    'password' => Hash::make('password'),
                    'aktif' => true,
                ]
            );
            if (! $akun->hasRole($role)) {
                $akun->assignRole($role);
            }

            PenerimaHibah::firstOrCreate(
                ['nama_lembaga' => $namaLembaga],
                [
                    'jenis_penerima' => 'lembaga',
                    'nama_ketua' => $namaKetua,
                    'nama_bendahara' => $namaBendahara,
                    'nama_bank' => 'Bank Nagari',
                    'nomor_rekening' => $noRek,
                    'email' => $email,
                    'user_id' => $akun->id,
                    'aktif' => true,
                ]
            );
        }

        $bidang = Bidang::where('nama', 'like', '%Pariwisata%')->first() ?? Bidang::first();
        $masterBarang = MasterBarang::first();

        $hibah = Hibah::firstOrCreate(
            ['penerima_hibah_id' => $penerima->id, 'tahun_anggaran' => 2026],
            [
                'bidang_id' => $bidang?->id,
                'judul_usulan' => 'Pengembangan dan Pengelolaan Geopark Ranah Minang Silokek TA 2026',
                'latar_belakang' => 'Mendukung konservasi geosite, pelatihan pemandu geowisata, edukasi, promosi, dan pemberdayaan masyarakat.',
                'status' => 'draft',
            ]
        );

        if ($hibah->kegiatans()->count() > 0) {
            return;
        }

        $kegiatanList = [
            ['Pemeliharaan dan Konservasi Geosite', '14 geosite terpelihara', 40000000],
            ['Pelatihan Pemandu Geowisata', '30 pemandu tersertifikasi', 30000000],
            ['Sosialisasi dan Edukasi Geopark', 'Masyarakat dan sekolah teredukasi', 25000000],
            ['Promosi Geopark', 'Materi promosi terbit', 30000000],
            ['Pemberdayaan Masyarakat Kawasan Geopark', 'Kelompok masyarakat terbina', 25000000],
        ];

        foreach ($kegiatanList as $idx => [$nama, $output, $nominal]) {
            $keg = HibahKegiatan::create([
                'hibah_id' => $hibah->id,
                'nama_kegiatan' => $nama,
                'output_kegiatan' => $output,
                'urutan' => $idx + 1,
            ]);

            if ($idx === 1) {
                $rincianKeg2 = [
                    ['Narasumber/instruktur eksternal', 4, 'org/keg', 1500000],
                    ['Bahan & modul pelatihan peserta', 30, 'paket', 200000],
                    ['Konsumsi pelatihan peserta', 2, 'hari', 3000000],
                    ['Sertifikasi/uji kompetensi pemandu', 30, 'orang', 300000],
                    ['Sewa tempat & peralatan pelatihan', 2, 'hari', 1500000],
                ];
                foreach ($rincianKeg2 as $rIdx => [$uraian, $vol, $satuan, $harga]) {
                    HibahRincian::create([
                        'hibah_kegiatan_id' => $keg->id,
                        'komponen_belanja_id' => $masterBarang?->id,
                        'uraian' => $uraian,
                        'spesifikasi' => $uraian,
                        'kategori_belanja' => 'pelatihan',
                        'volume' => $vol,
                        'satuan' => $satuan,
                        'harga_satuan' => $harga,
                        'harga_standar' => $harga,
                        'urutan' => $rIdx + 1,
                    ]);
                }
            } else {
                HibahRincian::create([
                    'hibah_kegiatan_id' => $keg->id,
                    'komponen_belanja_id' => $masterBarang?->id,
                    'uraian' => "Paket {$nama}",
                    'spesifikasi' => $output,
                    'kategori_belanja' => 'barang_jasa',
                    'volume' => 1,
                    'satuan' => 'paket',
                    'harga_satuan' => $nominal,
                    'harga_standar' => $nominal,
                    'urutan' => 1,
                ]);
            }
        }
    }
}
