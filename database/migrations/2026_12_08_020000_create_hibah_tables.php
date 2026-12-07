<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerima_hibahs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lembaga');
            $table->string('jenis_penerima', 50)->default('lembaga');
            $table->string('dasar_pembentukan')->nullable();
            $table->string('nomor_skt')->nullable();
            $table->date('tanggal_terdaftar')->nullable();
            $table->text('alamat')->nullable();
            $table->string('nama_ketua');
            $table->string('nama_bendahara');
            $table->string('nama_bank');
            $table->string('nomor_rekening');
            $table->string('npwp')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerima_hibah_id')->constrained('penerima_hibahs')->cascadeOnDelete();
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->unsignedSmallInteger('tahun_anggaran');
            $table->string('nomor_dpa_organisasi')->nullable();
            $table->string('judul_usulan');
            $table->text('latar_belakang')->nullable();
            $table->decimal('total_usulan', 15, 2)->default(0);
            $table->decimal('total_disetujui', 15, 2)->default(0);
            $table->string('status', 30)->default('draft');
            $table->string('nomor_sk_penetapan')->nullable();
            $table->date('tanggal_sk_penetapan')->nullable();
            $table->string('nomor_nphd')->nullable();
            $table->date('tanggal_nphd')->nullable();
            $table->string('file_nphd')->nullable();
            $table->decimal('total_dicairkan', 15, 2)->default(0);
            $table->decimal('total_lpj_diterima', 15, 2)->default(0);
            $table->decimal('sisa_dana', 15, 2)->default(0);
            $table->date('tanggal_setor_sisa')->nullable();
            $table->string('file_bukti_setor_sisa')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hibah_id')->constrained('hibahs')->cascadeOnDelete();
            $table->string('nama_kegiatan');
            $table->text('uraian_kegiatan')->nullable();
            $table->string('output_kegiatan')->nullable();
            $table->string('waktu_pelaksanaan')->nullable();
            $table->string('lokasi')->nullable();
            $table->decimal('total_rincian', 15, 2)->default(0);
            $table->decimal('total_realisasi', 15, 2)->default(0);
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_rincians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hibah_kegiatan_id')->constrained('hibah_kegiatans')->cascadeOnDelete();
            $table->foreignId('komponen_belanja_id')->nullable()->constrained('master_barangs')->nullOnDelete();
            $table->string('uraian');
            $table->string('spesifikasi');
            $table->string('kategori_belanja', 50)->default('barang_jasa');
            $table->decimal('volume', 12, 2)->default(1);
            $table->string('satuan', 50);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('harga_standar', 15, 2)->default(0);
            $table->decimal('jumlah', 15, 2)->default(0);
            $table->decimal('volume_realisasi', 12, 2)->default(0);
            $table->decimal('nilai_realisasi', 15, 2)->default(0);
            $table->unsignedInteger('urutan')->default(1);
            $table->unsignedInteger('versi_dpa')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_pencairans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hibah_id')->constrained('hibahs')->cascadeOnDelete();
            $table->unsignedInteger('termin_ke')->default(1);
            $table->date('tanggal');
            $table->decimal('jumlah', 15, 2);
            $table->string('file_bukti_transfer')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_lpjs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_lpj')->unique();
            $table->foreignId('hibah_id')->constrained('hibahs')->cascadeOnDelete();
            $table->foreignId('pencairan_id')->nullable()->constrained('hibah_pencairans')->nullOnDelete();
            $table->foreignId('disusun_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->unsignedSmallInteger('tahun_anggaran');
            $table->date('tanggal_disampaikan')->nullable();
            $table->string('periode')->nullable();
            $table->decimal('total_nilai_rencana', 15, 2)->default(0);
            $table->decimal('total_nilai_realisasi', 15, 2)->default(0);
            $table->string('status', 30)->default('disusun');
            $table->json('dokumen_syarat_files')->nullable();
            $table->string('file_sptjm')->nullable();
            $table->text('catatan_perbaikan')->nullable();
            $table->text('justifikasi_selisih')->nullable();
            $table->boolean('is_lpj_akhir')->default(false);
            $table->string('ttd_bendahara_penerima')->nullable();
            $table->string('ttd_ketua_penerima')->nullable();
            $table->date('tanggal_ditandatangani')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_detail_lpjs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hibah_lpj_id')->constrained('hibah_lpjs')->cascadeOnDelete();
            $table->foreignId('hibah_rincian_id')->constrained('hibah_rincians')->cascadeOnDelete();
            $table->string('nama_item_belanja');
            $table->string('satuan', 50);
            $table->decimal('kuantitas', 12, 2)->default(0);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('kuantitas_realisasi', 12, 2)->default(0);
            $table->decimal('harga_realisasi', 15, 2)->default(0);
            $table->decimal('subtotal_realisasi', 15, 2)->default(0);
            $table->string('nomor_bukti');
            $table->string('file_bukti');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_pemeriksaan_lpjs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hibah_lpj_id')->constrained('hibah_lpjs')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('checklist_data')->nullable();
            $table->string('hasil', 30);
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->string('entitas', 30);
            $table->unsignedBigInteger('entitas_id');
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_berikutnya', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('peran_saat_tindakan', 50)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['entitas', 'entitas_id']);
        });

        Schema::create('hibah_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hibah_id')->constrained('hibahs')->cascadeOnDelete();
            $table->foreignId('hibah_kegiatan_id')->nullable()->constrained('hibah_kegiatans')->nullOnDelete();
            $table->date('tanggal');
            $table->foreignId('petugas_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis', 20)->default('meja');
            $table->unsignedTinyInteger('progres_fisik_persen')->default(0);
            $table->text('temuan')->nullable();
            $table->text('tindak_lanjut')->nullable();
            $table->date('batas_tindak_lanjut')->nullable();
            $table->string('file_foto')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('hibah_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hibah_id')->constrained('hibahs')->cascadeOnDelete();
            $table->string('jenis_dokumen', 40);
            $table->string('nama_file');
            $table->string('file_path');
            $table->foreignId('diunggah_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hibah_dokumens');
        Schema::dropIfExists('hibah_monitorings');
        Schema::dropIfExists('hibah_riwayat_status');
        Schema::dropIfExists('hibah_pemeriksaan_lpjs');
        Schema::dropIfExists('hibah_detail_lpjs');
        Schema::dropIfExists('hibah_lpjs');
        Schema::dropIfExists('hibah_pencairans');
        Schema::dropIfExists('hibah_rincians');
        Schema::dropIfExists('hibah_kegiatans');
        Schema::dropIfExists('hibahs');
        Schema::dropIfExists('penerima_hibahs');
    }
};
