<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lokasi_absens', function (Blueprint $table) {
            $table->boolean('untuk_semua_pegawai')->default(false)->after('radius_meter');
        });

        Schema::create('lokasi_absen_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lokasi_absen_id')->constrained('lokasi_absens')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lokasi_absen_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi_absen_user');

        Schema::table('lokasi_absens', function (Blueprint $table) {
            $table->dropColumn('untuk_semua_pegawai');
        });
    }
};
