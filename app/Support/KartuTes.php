<?php

namespace App\Support;

use App\Models\Registration;
use App\Models\SpmbPaketSoal;

/**
 * Data kartu peserta tes SPMB.
 *
 * Satu sumber untuk kartu yang dicetak panitia (route /kartu-peserta) supaya
 * kode tes, jadwal, dan identitas peserta tidak berbeda dengan halaman
 * /spmb/kartu milik pendaftar.
 */
class KartuTes
{
    /** @return array{kode: string, gelombang: ?\App\Models\SpmbGelombang, jadwalHari: \Illuminate\Support\Collection, tanggalTes: ?\Carbon\CarbonInterface} */
    public static function untuk(Registration $registrasi): array
    {
        $gelombang = $registrasi->gelombangEfektif();

        $jadwalHari = $gelombang?->jadwalPerHari() ?? collect();

        // Tanggal tes = hari pertama jadwal gelombang; cadangan dari paket CBT.
        $tanggalJadwal = $jadwalHari
            ->flatten()
            ->filter(fn ($j) => (bool) $j->tanggal)
            ->sortBy(fn ($j) => $j->tanggal->timestamp)
            ->first()?->tanggal;

        $tanggalPaket = SpmbPaketSoal::untukPendaftar($registrasi)
            ->pluck('tanggal_tes')->filter()->sort()->last();

        return [
            'kode' => $registrasi->pastikanKodeTes(),
            'gelombang' => $gelombang,
            'jadwalHari' => $jadwalHari,
            'tanggalTes' => $tanggalJadwal ?? $tanggalPaket,
        ];
    }
}
