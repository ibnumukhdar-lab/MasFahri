<?php

namespace App\Support;

use App\Models\SpmbFormulir;

/**
 * Kelengkapan "Formulir Pendaftaran Murid Baru" (SpmbFormulir) untuk panitia.
 *
 * Satu sumber daftar kolom + label, dipakai kolom progres di tabel pendaftaran
 * dan halaman khusus "Cek kelengkapan data". Susunannya SAMA dengan dasbor
 * pendaftar (12 data pribadi + 6 ayah + 6 ibu + 1 pas foto = 25 kolom).
 */
class KelengkapanFormulir
{
    public const PRIBADI = [
        'nama_panggilan', 'nisn', 'nik', 'golongan_darah', 'tempat_lahir', 'tanggal_lahir',
        'suku_bangsa', 'anak_ke', 'dari_bersaudara', 'alamat_jalan', 'kelurahan', 'kecamatan',
    ];

    public const AYAH = ['alamat_ortu', 'ayah_nama', 'ayah_ttl', 'ayah_pendidikan', 'ayah_pekerjaan', 'ayah_penghasilan', 'ayah_telepon'];

    public const IBU = ['ibu_nama', 'ibu_ttl', 'ibu_pendidikan', 'ibu_pekerjaan', 'ibu_penghasilan', 'ibu_telepon'];

    public const LABEL = [
        'nama_panggilan' => 'Nama panggilan',
        'nisn' => 'NISN',
        'nik' => 'NIK',
        'golongan_darah' => 'Golongan darah',
        'tempat_lahir' => 'Tempat lahir',
        'tanggal_lahir' => 'Tanggal lahir',
        'suku_bangsa' => 'Suku bangsa',
        'anak_ke' => 'Anak ke-',
        'dari_bersaudara' => 'Dari berapa bersaudara',
        'alamat_jalan' => 'Alamat (jalan/dusun)',
        'kelurahan' => 'Kelurahan/Desa',
        'kecamatan' => 'Kecamatan',
        'alamat_ortu' => 'Alamat tinggal orang tua/wali',
        'ayah_nama' => 'Nama ayah',
        'ayah_ttl' => 'Tempat, tanggal lahir ayah',
        'ayah_pendidikan' => 'Pendidikan ayah',
        'ayah_pekerjaan' => 'Pekerjaan ayah',
        'ayah_penghasilan' => 'Penghasilan ayah',
        'ayah_telepon' => 'Telepon ayah',
        'ibu_nama' => 'Nama ibu',
        'ibu_ttl' => 'Tempat, tanggal lahir ibu',
        'ibu_pendidikan' => 'Pendidikan ibu',
        'ibu_pekerjaan' => 'Pekerjaan ibu',
        'ibu_penghasilan' => 'Penghasilan ibu',
        'ibu_telepon' => 'Telepon ibu',
        'foto_latar_merah' => 'Pas foto latar merah',
    ];

    public const PENGHASILAN_LABEL = [
        '<2jt' => 'Kurang dari Rp 2 juta',
        '2-5jt' => 'Rp 2 – 5 juta',
        '>5jt' => 'Lebih dari Rp 5 juta',
    ];

    /** Total kolom yang dihitung (tanpa kolom pembantu). */
    public static function total(): int
    {
        return count(self::PRIBADI) + count(self::AYAH) + count(self::IBU) + 1;
    }

    public static function label(string $kolom): string
    {
        return self::LABEL[$kolom] ?? ucfirst(str_replace('_', ' ', $kolom));
    }

    /**
     * Ringkasan kelengkapan.
     *
     * @return array{pribadi:int,ayah:int,ibu:int,isi:int,total:int,persen:int,adaFoto:bool,kurang:array<int,string>}
     */
    public static function ringkas(?SpmbFormulir $formulir): array
    {
        $ada = fn (string $k): bool => $formulir !== null && filled($formulir->{$k});

        $pribadi = count(array_filter(self::PRIBADI, $ada));
        $ayah = count(array_filter(self::AYAH, $ada));
        $ibu = count(array_filter(self::IBU, $ada));
        $adaFoto = $ada('foto_latar_merah');

        $isi = $pribadi + $ayah + $ibu + ($adaFoto ? 1 : 0);
        $total = self::total();

        return [
            'pribadi' => $pribadi,
            'ayah' => $ayah,
            'ibu' => $ibu,
            'isi' => $isi,
            'total' => $total,
            'persen' => (int) round(100 * $isi / $total),
            'adaFoto' => $adaFoto,
            'kurang' => self::kurang($formulir),
        ];
    }

    /**
     * Daftar label kolom yang masih kosong (urut sesuai formulir).
     *
     * @return array<int, string>
     */
    public static function kurang(?SpmbFormulir $formulir): array
    {
        $kurang = [];

        foreach (array_merge(self::PRIBADI, self::AYAH, self::IBU) as $kolom) {
            if ($formulir === null || ! filled($formulir->{$kolom})) {
                $kurang[] = self::label($kolom);
            }
        }

        if ($formulir === null || ! filled($formulir->foto_latar_merah)) {
            $kurang[] = self::label('foto_latar_merah');
        }

        return $kurang;
    }

    /** Nilai siap tampil (penghasilan diubah jadi kalimat). */
    public static function nilai(?SpmbFormulir $formulir, string $kolom): ?string
    {
        if ($formulir === null) {
            return null;
        }

        $nilai = $formulir->{$kolom};

        if ($kolom === 'tanggal_lahir' && $nilai) {
            return $formulir->tanggal_lahir?->locale('id')->translatedFormat('j F Y');
        }

        if (in_array($kolom, ['ayah_penghasilan', 'ibu_penghasilan'], true)) {
            return self::PENGHASILAN_LABEL[(string) $nilai] ?? $nilai;
        }

        return filled($nilai) ? (string) $nilai : null;
    }
}
