<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah enum status menjadi VARCHAR(50) agar mendukung status baru BKN & tetap kompatibel data lama
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengajuan_izins MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'menunggu_pertimbangan_atasan'");
        }

        Schema::table('pengajuan_izins', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan_izins', 'alamat_cuti')) {
                $table->string('alamat_cuti')->nullable()->after('alasan');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'telepon_cuti')) {
                $table->string('telepon_cuti', 30)->nullable()->after('alamat_cuti');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'alasan_pengecualian_pppk')) {
                $table->string('alasan_pengecualian_pppk')->nullable()->after('telepon_cuti');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'kelahiran_anak_ke')) {
                $table->unsignedTinyInteger('kelahiran_anak_ke')->nullable()->after('alasan_pengecualian_pppk');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'atasan_langsung_id')) {
                $table->foreignId('atasan_langsung_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pengajuan_izins', 'pertimbangan_atasan')) {
                $table->string('pertimbangan_atasan', 30)->nullable()->after('atasan_langsung_id');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'alasan_pertimbangan_atasan')) {
                $table->text('alasan_pertimbangan_atasan')->nullable()->after('pertimbangan_atasan');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'tanggal_pertimbangan_atasan')) {
                $table->timestamp('tanggal_pertimbangan_atasan')->nullable()->after('alasan_pertimbangan_atasan');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'pybmc_id')) {
                $table->foreignId('pybmc_id')->nullable()->after('tanggal_pertimbangan_atasan')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pengajuan_izins', 'keputusan_pybmc')) {
                $table->string('keputusan_pybmc', 30)->nullable()->after('pybmc_id');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'alasan_keputusan_pybmc')) {
                $table->text('alasan_keputusan_pybmc')->nullable()->after('keputusan_pybmc');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'tanggal_keputusan_pybmc')) {
                $table->timestamp('tanggal_keputusan_pybmc')->nullable()->after('alasan_keputusan_pybmc');
            }
            if (! Schema::hasColumn('pengajuan_izins', 'saldo_dikurangi')) {
                $table->boolean('saldo_dikurangi')->default(false)->after('tanggal_keputusan_pybmc');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'tmt_cpns_pppk')) {
                $table->date('tmt_cpns_pppk')->nullable()->after('tmt_pangkat');
            }
            if (! Schema::hasColumn('users', 'tanggal_mulai_perjanjian')) {
                $table->date('tanggal_mulai_perjanjian')->nullable()->after('tmt_cpns_pppk');
            }
            if (! Schema::hasColumn('users', 'tanggal_berakhir_perjanjian')) {
                $table->date('tanggal_berakhir_perjanjian')->nullable()->after('tanggal_mulai_perjanjian');
            }
            if (! Schema::hasColumn('users', 'cuti_n_1_terpakai')) {
                $table->unsignedSmallInteger('cuti_n_1_terpakai')->default(0)->after('kuota_cuti');
            }
            if (! Schema::hasColumn('users', 'cuti_n_2_terpakai')) {
                $table->unsignedSmallInteger('cuti_n_2_terpakai')->default(0)->after('cuti_n_1_terpakai');
            }
            if (! Schema::hasColumn('users', 'sisa_cuti_n_1')) {
                $table->unsignedSmallInteger('sisa_cuti_n_1')->nullable()->after('cuti_n_2_terpakai');
            }
            if (! Schema::hasColumn('users', 'sisa_cuti_n_2')) {
                $table->unsignedSmallInteger('sisa_cuti_n_2')->nullable()->after('sisa_cuti_n_1');
            }
            if (! Schema::hasColumn('users', 'cuti_n_1_ditangguhkan')) {
                $table->boolean('cuti_n_1_ditangguhkan')->default(false)->after('sisa_cuti_n_2');
            }
        });

        Schema::table('pengaturan_aplikasis', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_aplikasis', 'pybmc_user_id')) {
                $table->foreignId('pybmc_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pengaturan_aplikasis', 'pybmc_jabatan_label')) {
                $table->string('pybmc_jabatan_label')->nullable();
            }
            if (! Schema::hasColumn('pengaturan_aplikasis', 'pybmc_nomor_delegasi')) {
                $table->string('pybmc_nomor_delegasi')->nullable();
            }
            if (! Schema::hasColumn('pengaturan_aplikasis', 'pybmc_kabid_delegasi_ids')) {
                $table->json('pybmc_kabid_delegasi_ids')->nullable();
            }
        });

        // Tandai pengajuan cuti lama yang sudah disetujui agar saldo_dikurangi tetap konsisten
        DB::table('pengajuan_izins')
            ->where('status', 'disetujui')
            ->update(['saldo_dikurangi' => true]);
    }

    public function down(): void
    {
        Schema::table('pengaturan_aplikasis', function (Blueprint $table) {
            foreach (['pybmc_kabid_delegasi_ids', 'pybmc_nomor_delegasi', 'pybmc_jabatan_label', 'pybmc_user_id'] as $col) {
                if (Schema::hasColumn('pengaturan_aplikasis', $col)) {
                    if ($col === 'pybmc_user_id') {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter([
                'tmt_cpns_pppk',
                'tanggal_mulai_perjanjian',
                'tanggal_berakhir_perjanjian',
                'cuti_n_1_terpakai',
                'cuti_n_2_terpakai',
                'sisa_cuti_n_1',
                'sisa_cuti_n_2',
                'cuti_n_1_ditangguhkan',
            ], fn ($c) => Schema::hasColumn('users', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('pengajuan_izins', function (Blueprint $table) {
            foreach (['atasan_langsung_id', 'pybmc_id'] as $fk) {
                if (Schema::hasColumn('pengajuan_izins', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            $cols = array_filter([
                'alamat_cuti',
                'telepon_cuti',
                'alasan_pengecualian_pppk',
                'kelahiran_anak_ke',
                'pertimbangan_atasan',
                'alasan_pertimbangan_atasan',
                'tanggal_pertimbangan_atasan',
                'keputusan_pybmc',
                'alasan_keputusan_pybmc',
                'tanggal_keputusan_pybmc',
                'saldo_dikurangi',
            ], fn ($c) => Schema::hasColumn('pengajuan_izins', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
