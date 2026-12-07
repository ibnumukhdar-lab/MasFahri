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

        // Hari tes yang DITETAPKAN panitia lebih dulu; kalau tidak ada, hari pertama gelombang.
        $ditetapkan = $registrasi->jadwalDitetapkan;

        if ($ditetapkan?->tanggal) {
            $kunci = $ditetapkan->tanggal->toDateString();
            $jadwalHari = $jadwalHari->has($kunci)
                ? $jadwalHari->only([$kunci])
                : collect([$kunci => collect([$ditetapkan])]);
        }

        // Tanggal tes = hari pertama jadwal (setelah penyaringan); cadangan dari paket CBT.
        $tanggalJadwal = $jadwalHari
            ->flatten()
            ->filter(fn ($j) => (bool) $j->tanggal)
            ->sortBy(fn ($j) => $j->tanggal->timestamp)
            ->first()?->tanggal;

        $tanggalPaket = SpmbPaketSoal::untukPendaftar($registrasi)
            ->pluck('tanggal_tes')->filter()->sort()->last();

        // Pas foto: utamakan foto formulir (latar merah), cadangan foto biodata lama.
        // URL relatif (bukan asset()) supaya tidak bergantung APP_URL.
        $foto = filled($registrasi->formulir?->foto_latar_merah)
            ? '/media/'.$registrasi->formulir->foto_latar_merah
            : (filled($registrasi->biodata?->foto) ? '/media/'.$registrasi->biodata->foto : null);

        // Identitas orang tua untuk bagian wawancara (formulir dulu, cadangan biodata).
        $ayah = filled($registrasi->formulir?->ayah_nama)
            ? $registrasi->formulir->ayah_nama
            : $registrasi->biodata?->nama_ayah;
        $ibu = filled($registrasi->formulir?->ibu_nama)
            ? $registrasi->formulir->ibu_nama
            : $registrasi->biodata?->nama_ibu;

        return [
            'kode' => $registrasi->pastikanKodeTes(),
            'gelombang' => $gelombang,
            'jadwalHari' => $jadwalHari,
            'tanggalTes' => $tanggalJadwal ?? $tanggalPaket,
            'foto' => $foto,
            'ayah' => $ayah,
            'ibu' => $ibu,
            'wali' => $registrasi->nama_wali,
            'kota' => $registrasi->kota_asal,
            'wa' => $registrasi->whatsapp,
        ];
    }
}
