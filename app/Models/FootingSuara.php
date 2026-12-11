<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu suara pada Footing (voting penampilan favorit GESENTA). */
class FootingSuara extends Model
{
    protected $table = 'footing_suaras';

    protected $guarded = ['id'];

    protected $casts = [
        'penampilan' => 'integer',
    ];

    public const KATEGORI = [
        'orang_tua' => 'Orang Tua / Wali',
        'tamu'      => 'Tamu Undangan',
        'guru'      => 'Guru / Pegawai',
        'siswa'     => 'Siswa',
    ];

    /** Status voting: buka | tutup (disimpan di settings). */
    public static function status(): string
    {
        return \App\Models\Setting::ambil('footing_status', 'buka') === 'tutup' ? 'tutup' : 'buka';
    }

    public static function buka(): void
    {
        Setting::simpan(['footing_status' => 'buka']);
    }

    public static function tutup(): void
    {
        Setting::simpan(['footing_status' => 'tutup']);
    }

    /**
     * Hasil voting: semua penampilan dari config + jumlah suara, persen, ranking.
     * Urutan: suara terbanyak → nomor penampilan.
     */
    public static function hasil(): array
    {
        $daftar = (array) config('gesenta.penampilan', []);
        $hitung = static::selectRaw('penampilan, COUNT(*) AS n')->groupBy('penampilan')->pluck('n', 'penampilan');

        $total = (int) $hitung->sum();
        $baris = [];

        foreach ($daftar as $i => $nama) {
            $nomor = $i + 1;
            $n = (int) ($hitung[$nomor] ?? 0);

            $baris[] = [
                'nomor'   => $nomor,
                'nama'    => $nama,
                'suara'   => $n,
                'persen'  => $total > 0 ? round($n / $total * 100, 1) : 0.0,
                'penutup' => $i === count($daftar) - 1,
            ];
        }

        usort($baris, fn ($a, $b) => [$b['suara'], $a['nomor']] <=> [$a['suara'], $b['nomor']]);

        $rank = 0;
        $sebelum = null;
        foreach ($baris as $i => $b) {
            if ($sebelum === null || $b['suara'] !== $sebelum) {
                $rank = $i + 1;
                $sebelum = $b['suara'];
            }
            $baris[$i]['rank'] = $rank;
        }

        return [
            'total' => $total,
            'baris' => $baris,
            'teratas' => $total > 0 ? $baris[0] : null,
        ];
    }
}
