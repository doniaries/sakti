<?php

use Database\Seeders\PembinaanDisiplinSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(PembinaanDisiplinSeeder::class)->run();
    }

    public function down(): void
    {
        // Tidak ada rollback untuk sinkronisasi seeder bank materi PNG
    }
};
