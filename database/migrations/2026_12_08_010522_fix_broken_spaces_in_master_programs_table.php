<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $replacements = [
            'KAP ASITAS' => 'KAPASITAS',
            'PEMERINT AHAN' => 'PEMERINTAHAN',
            'KABUP ATEN' => 'KABUPATEN',
        ];

        DB::table('master_programs')->orderBy('id')->chunkById(100, function ($rows) use ($replacements): void {
            foreach ($rows as $row) {
                $nama = (string) ($row->nama_program ?? '');
                $fixed = strtr($nama, $replacements);
                if ($fixed !== $nama) {
                    DB::table('master_programs')->where('id', $row->id)->update(['nama_program' => $fixed]);
                }
            }
        });
    }

    public function down(): void
    {
        // Data cleanup migration
    }
};
