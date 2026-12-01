<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Jam tiap tahapan tes tidak dipakai lagi (arahan Fahri 1 Des 2026):
 * satu tanggal = satu hari tes, semua tahapan boleh dilakukan sepanjang hari.
 * Data lama dibersihkan supaya tampilan tidak lagi menyebut jam.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('spmb_jadwal_tes')->update([
            'jam_mulai' => null,
            'jam_selesai' => null,
        ]);

        // Paket CBT yang dulu menyalin jam jadwal ikut dibersihkan (gerbang tes
        // sekarang memakai TANGGAL jadwal, bukan jendela jam paket).
        DB::table('spmb_paket_soal')
            ->whereNotNull('jadwal_tes_id')
            ->update([
                'mulai_pada' => null,
                'selesai_pada' => null,
            ]);
    }

    public function down(): void
    {
        // Tidak dikembalikan: jam lama bukan data yang perlu dipulihkan.
    }
};
