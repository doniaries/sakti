<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'status_perpanjangan_perjanjian')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('status_perpanjangan_perjanjian', 30)->nullable()->after('tanggal_berakhir_perjanjian');
            });
        }

        Schema::create('disiplin_konfigurasi_aturans', function (Blueprint $table): void {
            $table->id();
            $table->enum('status_kepegawaian', ['pns', 'pppk', 'pppk_paruh_waktu'])->index();
            $table->enum('tingkat_hukuman', ['ringan', 'sedang', 'berat'])->index();
            $table->string('kode_hukuman', 60);
            $table->string('nama_hukuman', 255);
            $table->unsignedSmallInteger('ambang_alpa_min')->nullable();
            $table->unsignedSmallInteger('ambang_alpa_max')->nullable();
            $table->unsignedSmallInteger('ambang_alpa_beruntun')->nullable();
            $table->unsignedSmallInteger('ambang_telat_bulanan')->nullable();
            $table->text('dasar_hukum_konsideran');
            $table->string('status_aturan_lokal', 255);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->unique(['status_kepegawaian', 'kode_hukuman'], 'uq_disiplin_aturan_kode');
        });

        Schema::create('kasus_disiplins', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_register', 60)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('atasan_langsung_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pejabat_pemeriksa_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pejabat_penghukum_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->foreignId('konfigurasi_aturan_id')->nullable()->constrained('disiplin_konfigurasi_aturans')->nullOnDelete();

            $table->enum('jenis_asn', ['pns', 'pppk', 'pppk_paruh_waktu'])->index();
            $table->text('dasar_hukum_kasus');
            $table->string('status_aturan_lokal', 255);

            $table->enum('sumber_deteksi', ['otomatis_presensi', 'manual', 'pengaduan', 'amob'])->default('manual');
            $table->enum('dasar_pelanggaran', ['terlambat', 'tidak_hadir', 'pulang_cepat', 'lhk_kinerja', 'kewajiban_lain'])->default('tidak_hadir');
            $table->boolean('is_penugasan_lisan_tanpa_st')->default(false);
            $table->text('uraian_dugaan');

            $table->date('tanggal_mulai_pelanggaran')->nullable();
            $table->date('tanggal_akhir_pelanggaran')->nullable();
            $table->unsignedInteger('jumlah_hari_pelanggaran')->default(0);
            $table->date('tanggal_dugaan_diketahui');
            $table->string('sumber_diketahui', 120);

            $table->enum('kategori_dugaan', ['ringan', 'sedang', 'berat'])->nullable();
            $table->string('status_alur', 40)->default('deteksi')->index();
            $table->boolean('is_menunggu_arahan_pimpinan')->default(false);
            $table->timestamp('menunggu_arahan_sejak')->nullable();

            $table->date('deadline_klarifikasi_at')->nullable();
            $table->date('tanggal_panggilan_1')->nullable();
            $table->date('tanggal_pemeriksaan_1')->nullable();
            $table->date('tanggal_panggilan_2')->nullable();
            $table->date('tanggal_pemeriksaan_2')->nullable();
            $table->date('deadline_penyerahan_sk_at')->nullable();
            $table->date('deadline_kirim_sk_at')->nullable();
            $table->date('tmt_efektif_otomatis_at')->nullable();
            $table->date('deadline_perbup_30_hari_at')->nullable();

            $table->string('tingkat_hukuman', 20)->nullable();
            $table->string('jenis_hukuman', 255)->nullable();
            $table->date('tmt_hukuman')->nullable();
            $table->text('catatan_penyelesaian')->nullable();
            $table->foreignId('disetujui_penutupan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_penutupan_at')->nullable();
            $table->string('hash_dokumen', 64)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kasus_disiplin_temuans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kasus_disiplin_id')->constrained('kasus_disiplins')->cascadeOnDelete();
            $table->foreignId('absensi_harian_id')->nullable()->constrained('absensi_harian')->nullOnDelete();
            $table->date('tanggal_kejadian');
            $table->enum('jenis_temuan', ['absensi', 'jam_kerja', 'lhk', 'kontak_pegawai', 'penugasan_lisan', 'pemantauan'])->default('absensi');
            $table->text('uraian_fakta');
            $table->string('kanal_kontak', 40)->nullable();
            $table->timestamp('waktu_kontak')->nullable();
            $table->string('saksi', 255)->nullable();
            $table->string('bukti_file', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kasus_disiplin_dokumens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kasus_disiplin_id')->constrained('kasus_disiplins')->cascadeOnDelete();
            $table->string('tahap', 40)->index();
            $table->string('jenis_dokumen', 60)->index();
            $table->string('nomor_surat', 120)->nullable();
            $table->date('tanggal_surat')->nullable();
            $table->text('isi_ringkas')->nullable();
            $table->text('disposisi_pimpinan')->nullable();
            $table->text('arahan_lisan_pimpinan')->nullable();
            $table->string('saksi_arahan', 255)->nullable();
            $table->timestamp('waktu_arahan')->nullable();
            $table->string('file_pdf', 500)->nullable();
            $table->string('file_scan_ttd_basah', 500)->nullable();
            $table->timestamp('disetujui_pegawai_at')->nullable();
            $table->foreignId('disetujui_pejabat_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pejabat_at')->nullable();
            $table->boolean('penolakan_ttd_pegawai')->default(false);
            $table->string('catatan_penolakan_ttd', 255)->nullable();
            $table->timestamp('notifikasi_terkirim_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kasus_disiplin_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kasus_disiplin_id')->constrained('kasus_disiplins')->cascadeOnDelete();
            $table->string('dari_status', 40)->nullable();
            $table->string('ke_status', 40);
            $table->string('aksi', 50)->default('transisi');
            $table->foreignId('aktor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('pembinaan_materis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_modul', 30)->unique();
            $table->string('judul', 255);
            $table->string('kategori', 60)->index();
            $table->text('ringkasan')->nullable();
            $table->text('teks_ringkas_wa')->nullable();
            $table->string('file_pdf', 500)->nullable();
            $table->string('file_gambar', 500)->nullable();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->boolean('is_aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pembinaan_materi_bacaans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pembinaan_materi_id')->constrained('pembinaan_materis')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('dibaca_at');
            $table->unsignedInteger('durasi_detik')->default(0);
            $table->timestamps();

            $table->unique(['pembinaan_materi_id', 'user_id'], 'uq_materi_bacaan_user');
        });

        Schema::create('pembinaan_kuis_pertanyaans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pembinaan_materi_id')->constrained('pembinaan_materis')->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->string('opsi_a', 255);
            $table->string('opsi_b', 255);
            $table->string('opsi_c', 255);
            $table->string('opsi_d', 255);
            $table->enum('jawaban_benar', ['a', 'b', 'c', 'd']);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('pembinaan_kuis_hasils', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pembinaan_materi_id')->constrained('pembinaan_materis')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('jumlah_soal');
            $table->unsignedTinyInteger('jumlah_benar');
            $table->unsignedTinyInteger('skor');
            $table->boolean('lulus')->default(false);
            $table->timestamp('dikerjakan_at');
            $table->timestamps();
        });

        Schema::create('pembinaan_kegiatans', function (Blueprint $table): void {
            $table->id();
            $table->string('judul', 255);
            $table->enum('jenis', ['briefing_pembekalan', 'pembinaan_awal', 'konsultasi', 'pengaduan', 'pemeriksaan', 'penyampaian_keputusan'])->default('briefing_pembekalan');
            $table->date('tanggal')->index();
            $table->time('waktu_mulai')->nullable();
            $table->time('waktu_selesai')->nullable();
            $table->string('tempat_media', 255)->nullable();
            $table->boolean('is_virtual')->default(false);
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->foreignId('pembina_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pembinaan_materi_id')->nullable()->constrained('pembinaan_materis')->nullOnDelete();
            $table->foreignId('kasus_disiplin_id')->nullable()->constrained('kasus_disiplins')->nullOnDelete();
            $table->text('catatan_hasil')->nullable();
            $table->text('komitmen_perbaikan')->nullable();
            $table->date('tenggat_pemantauan')->nullable();
            $table->enum('status', ['terjadwal', 'berlangsung', 'selesai'])->default('terjadwal')->index();
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditutup_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pembinaan_kegiatan_pesertas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pembinaan_kegiatan_id')->constrained('pembinaan_kegiatans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status_hadir', ['hadir', 'izin', 'sakit', 'alpa'])->default('hadir');
            $table->timestamp('waktu_absen')->nullable();
            $table->timestamp('disetujui_peserta_at')->nullable();
            $table->timestamp('diverifikasi_pembina_at')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['pembinaan_kegiatan_id', 'user_id'], 'uq_kegiatan_peserta');
        });

        Schema::create('pembinaan_kegiatan_buktis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pembinaan_kegiatan_id')->constrained('pembinaan_kegiatans')->cascadeOnDelete();
            $table->enum('jenis_bukti', ['daftar_hadir', 'materi', 'dokumen_hasil_pdf', 'foto_kegiatan', 'ttd_basah_scan']);
            $table->string('judul_bukti', 255)->nullable();
            $table->string('file_path', 500);
            $table->text('catatan_tambahan')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('konsultasi_pengaduans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_tiket', 40)->unique();
            $table->foreignId('pelapor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('terlapor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->enum('jenis', ['konsultasi_disiplin', 'pengaduan_pelanggaran', 'keberatan_penugasan'])->default('konsultasi_disiplin');
            $table->boolean('is_rahasia')->default(true);
            $table->string('judul', 255);
            $table->text('uraian');
            $table->timestamp('jadwal_konsultasi_at')->nullable();
            $table->string('media_konsultasi', 60)->nullable();
            $table->string('bukti_lampiran', 500)->nullable();
            $table->enum('status', ['masuk', 'ditelaah', 'ditindaklanjuti', 'selesai'])->default('masuk')->index();
            $table->foreignId('penangan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('tanggapan_resmi')->nullable();
            $table->timestamp('ditanggapi_at')->nullable();
            $table->foreignId('kasus_disiplin_id')->nullable()->constrained('kasus_disiplins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('laporan_triwulan_disiplins', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('triwulan');
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->string('nomor_surat_pengantar', 120)->nullable();
            $table->json('ringkasan_data')->nullable();
            $table->string('file_pdf', 500)->nullable();
            $table->string('file_excel', 500)->nullable();
            $table->enum('status', ['draft', 'diajukan_kadis', 'disetujui_kadis', 'terkirim_bkpsdm'])->default('draft');
            $table->foreignId('disetujui_kadis_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->text('catatan_kadis')->nullable();
            $table->timestamp('dikirim_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'triwulan'], 'uq_laporan_triwulan_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_triwulan_disiplins');
        Schema::dropIfExists('konsultasi_pengaduans');
        Schema::dropIfExists('pembinaan_kegiatan_buktis');
        Schema::dropIfExists('pembinaan_kegiatan_pesertas');
        Schema::dropIfExists('pembinaan_kegiatans');
        Schema::dropIfExists('pembinaan_kuis_hasils');
        Schema::dropIfExists('pembinaan_kuis_pertanyaans');
        Schema::dropIfExists('pembinaan_materi_bacaans');
        Schema::dropIfExists('pembinaan_materis');
        Schema::dropIfExists('kasus_disiplin_status_logs');
        Schema::dropIfExists('kasus_disiplin_dokumens');
        Schema::dropIfExists('kasus_disiplin_temuans');
        Schema::dropIfExists('kasus_disiplins');
        Schema::dropIfExists('disiplin_konfigurasi_aturans');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'status_perpanjangan_perjanjian')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('status_perpanjangan_perjanjian');
            });
        }
    }
};
