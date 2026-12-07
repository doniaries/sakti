<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_wfh_approvals', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_jumat')->unique();
            $table->unsignedTinyInteger('minggu_ke');
            $table->string('wfh_group', 1);
            $table->string('status', 20)->default('menunggu');
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_wfh_approvals');
    }
};
