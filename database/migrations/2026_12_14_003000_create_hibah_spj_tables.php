<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penerima_hibahs') && ! Schema::hasColumn('penerima_hibahs', 'ketua_user_id')) {
            Schema::table('penerima_hibahs', function (Blueprint $table): void {
                $table->foreignId('ketua_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('hibah_spjs')) {
            Schema::create('hibah_spjs', function (Blueprint $table): void {
                $table->id();
                $table->string('nomor_spj')->unique();
                $table->foreignId('hibah_id')->constrained('hibahs')->cascadeOnDelete();
                $table->foreignId('hibah_pencairan_id')->nullable()->constrained('hibah_pencairans')->nullOnDelete();
                $table->foreignId('hibah_rincian_id')->nullable()->constrained('hibah_rincians')->nullOnDelete();
                $table->foreignId('bendahara_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('ketua_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('tahun_anggaran')->default(2026);
                $table->date('tanggal_pengajuan');
                $table->date('tanggal_batas_pengiriman')->nullable();
                $table->foreignId('master_toko_id')->nullable()->constrained('master_tokos')->nullOnDelete();
                $table->string('nama_toko')->nullable();
                $table->string('alamat_toko')->nullable();
                $table->string('telepon_toko')->nullable();
                $table->string('nama_bank')->nullable();
                $table->string('metode_pembayaran')->nullable();
                $table->string('penerima_nama')->nullable();
                $table->string('penerima_identitas')->nullable();
                $table->decimal('total_nilai_rencana', 15, 2)->default(0);
                $table->decimal('total_nilai_realisasi', 15, 2)->default(0);
                $table->string('status', 50)->default('draft');
                $table->string('file_nota_penjual')->nullable();
                $table->string('file_kwitansi')->nullable();
                $table->string('file_dokumentasi_barang')->nullable();
                $table->json('dokumen_syarat_files')->nullable();
                $table->text('catatan_ketua')->nullable();
                $table->timestamp('tanggal_persetujuan_ketua')->nullable();
                $table->date('tanggal_dicairkan')->nullable();
                $table->string('nomor_bukti_kas')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hibah_spj_details')) {
            Schema::create('hibah_spj_details', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('hibah_spj_id')->constrained('hibah_spjs')->cascadeOnDelete();
                $table->string('nama_item_belanja');
                $table->string('satuan', 50)->default('Unit');
                $table->decimal('kuantitas', 12, 2)->default(1);
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hibah_spj_details');
        Schema::dropIfExists('hibah_spjs');

        if (Schema::hasTable('penerima_hibahs') && Schema::hasColumn('penerima_hibahs', 'ketua_user_id')) {
            Schema::table('penerima_hibahs', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('ketua_user_id');
            });
        }
    }
};
