<?php

namespace Tests\Feature;

use App\Livewire\Mobile\Izin\Index as MobileIzinIndex;
use App\Livewire\Mobile\Persetujuan;
use App\Models\LhkPekerjaan;
use App\Models\PengajuanIzin;
use App\Models\PengajuanSpj;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class MobilePersetujuanValidationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pegawai_biasa_tidak_bisa_approve_atau_reject_lhk_dan_spj(): void
    {
        $pegawai = User::whereHas('roles', fn ($q) => $q->where('name', 'pegawai'))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', '!=', 'pegawai'))
            ->first();
        $lhk = $pegawai
            ? LhkPekerjaan::whereHas('lhk.user', fn ($q) => $q->where('atasan_id', '!=', $pegawai->id)->orWhereNull('atasan_id'))->first()
            : null;
        $spj = PengajuanSpj::first();

        if (! $pegawai) {
            $this->markTestSkipped('Tidak ada user role pegawai untuk pengujian.');
        }

        if ($lhk) {
            $statusAwal = $lhk->status_verifikasi;
            Livewire::actingAs($pegawai)
                ->test(Persetujuan::class)
                ->call('approveLhk', $lhk->id);
            $this->assertSame($statusAwal, $lhk->fresh()->status_verifikasi);

            Livewire::actingAs($pegawai)
                ->test(Persetujuan::class)
                ->call('rejectLhk', $lhk->id, 'Alasan uji');
            $this->assertSame($statusAwal, $lhk->fresh()->status_verifikasi);
        }

        if ($spj) {
            $statusAwal = $spj->status;
            Livewire::actingAs($pegawai)
                ->test(Persetujuan::class)
                ->call('approveSpj', $spj->id);
            $this->assertSame($statusAwal, $spj->fresh()->status);

            Livewire::actingAs($pegawai)
                ->test(Persetujuan::class)
                ->call('revisiSpj', $spj->id, 'Catatan revisi');
            $this->assertSame($statusAwal, $spj->fresh()->status);
        }

        $this->assertTrue(true);
    }

    public function test_reject_dan_kembalikan_di_persetujuan_menolak_catatan_kosong(): void
    {
        $admin = User::where('email', 'superadmin@gmail.com')->first()
            ?? User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'superadmin']))->first();

        $this->assertNotNull($admin);

        $lhk = LhkPekerjaan::first();
        if ($lhk) {
            $statusAwal = $lhk->status_verifikasi;
            Livewire::actingAs($admin)
                ->test(Persetujuan::class)
                ->call('rejectLhk', $lhk->id, '')
                ->assertDispatched('persetujuan-toast');
            $this->assertSame($statusAwal, $lhk->fresh()->status_verifikasi);
        }

        $spj = PengajuanSpj::first();
        if ($spj) {
            $statusAwal = $spj->status;
            Livewire::actingAs($admin)
                ->test(Persetujuan::class)
                ->call('revisiSpj', $spj->id, ' ')
                ->assertDispatched('persetujuan-toast');
            $this->assertSame($statusAwal, $spj->fresh()->status);
        }
    }

    public function test_kembalikan_cuti_wajib_isi_pesan_dan_tersimpan_di_catatan_atasan(): void
    {
        $admin = User::where('email', 'superadmin@gmail.com')->first()
            ?? User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'superadmin']))->first();
        $izin = PengajuanIzin::whereIn('status', ['menunggu', 'menunggu_pertimbangan_atasan', 'menunggu_keputusan_pybmc', 'menunggu_kadis', 'disetujui'])->first();

        if (! $admin || ! $izin) {
            $this->markTestSkipped('Data pengajuan izin belum tersedia untuk pengujian.');
        }

        Livewire::actingAs($admin)
            ->test(MobileIzinIndex::class)
            ->call('bukaModalAksi', $izin->id, 'kembalikan')
            ->set('catatanAksi', '')
            ->call('eksekusiAksi')
            ->assertHasErrors(['catatanAksi']);

        Livewire::actingAs($admin)
            ->test(MobileIzinIndex::class)
            ->call('bukaModalAksi', $izin->id, 'kembalikan')
            ->set('catatanAksi', 'Tanggal cuti mohon disesuaikan dengan jadwal rapat')
            ->call('eksekusiAksi')
            ->assertHasNoErrors();

        $fresh = $izin->fresh();
        $this->assertSame('dikembalikan', $fresh->status);
        $this->assertStringContainsString('Tanggal cuti mohon disesuaikan dengan jadwal rapat', (string) $fresh->catatan_atasan);
    }

    public function test_persetujuan_kembalikan_dan_tolak_izin_mengubah_status_dan_menyimpan_pesan(): void
    {
        $admin = User::where('email', 'superadmin@gmail.com')->first()
            ?? User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'superadmin']))->first();
        $izin = PengajuanIzin::whereIn('status', ['menunggu', 'menunggu_pertimbangan_atasan', 'menunggu_keputusan_pybmc', 'menunggu_kadis'])->first();

        if (! $admin || ! $izin) {
            $this->markTestSkipped('Data pengajuan izin menunggu belum tersedia untuk pengujian.');
        }

        // Kembalikan dari Persetujuan harus mengubah status ke dikembalikan & menyimpan pesan
        Livewire::actingAs($admin)
            ->test(Persetujuan::class)
            ->call('resetIzinStatus', $izin->id, 'Mohon lengkapi surat pengantar bidang');

        $afterReturn = $izin->fresh();
        $this->assertSame('dikembalikan', $afterReturn->status);
        $this->assertStringContainsString('Mohon lengkapi surat pengantar bidang', (string) $afterReturn->catatan_atasan);

        // Uji Tolak pada pengajuan yang sedang menunggu keputusan PyBMC
        $izinPybmc = PengajuanIzin::whereIn('status', ['menunggu_keputusan_pybmc', 'menunggu_kadis'])->first();
        if ($izinPybmc) {
            Livewire::actingAs($admin)
                ->test(Persetujuan::class)
                ->call('rejectIzin', $izinPybmc->id, 'Jadwal bentrok dengan kegiatan dinas');

            $afterReject = $izinPybmc->fresh();
            $this->assertSame('tidak_disetujui', $afterReject->status);
            $this->assertSame('Jadwal bentrok dengan kegiatan dinas', $afterReject->alasan_keputusan_pybmc);
        }
    }
}
