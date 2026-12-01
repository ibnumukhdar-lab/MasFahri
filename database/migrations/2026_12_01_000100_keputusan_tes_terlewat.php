<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan panitia untuk pendaftar yang terlewat hari tes:
 * diikutkan ke tes berikutnya (jadwal mana) atau tidak diikutkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('registrations', 'keputusan_terlewat')) {
                $table->string('keputusan_terlewat')->nullable();      // ikut_berikutnya | tidak_diikutkan
            }
            if (! Schema::hasColumn('registrations', 'tes_ikut_jadwal_id')) {
                $table->unsignedBigInteger('tes_ikut_jadwal_id')->nullable(); // jadwal hari tes susulan
            }
            if (! Schema::hasColumn('registrations', 'keputusan_pada')) {
                $table->dateTime('keputusan_pada')->nullable();
            }
            if (! Schema::hasColumn('registrations', 'keputusan_oleh')) {
                $table->string('keputusan_oleh')->nullable();          // nama panitia yang memutuskan
            }
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            foreach (['keputusan_terlewat', 'tes_ikut_jadwal_id', 'keputusan_pada', 'keputusan_oleh'] as $kolom) {
                if (Schema::hasColumn('registrations', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
