<?php

namespace App\Support;

use App\Models\Registration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus data pendaftar SPMB (isian ganda / spam).
 *
 * Sebelum menghapus, seluruh data disalin ke berkas JSON di disk lokal
 * (storage/app/hapus-pendaftar/) supaya masih bisa dipulihkan manual kalau
 * ternyata yang terhapus adalah pendaftar sungguhan. Berkas media
 * (pas foto, bukti transfer) ikut dihapus agar tidak menumpuk.
 */
class HapusPendaftar
{
    /**
     * Hapus satu pendaftar beserta formulir, biodata, hasil CBT, nilai BTQ,
     * wawancara, dan berkas medianya.
     *
     * @return string path relatif arsip JSON (disk lokal)
     */
    public static function hapus(Registration $registrasi, ?int $olehId = null, ?string $olehNama = null): string
    {
        $registrasi->loadMissing(['formulir', 'biodata']);

        $arsip = [
            'dihapus_pada' => now()->toDateTimeString(),
            'dihapus_oleh' => ['id' => $olehId, 'nama' => $olehNama],
            'registrasi' => $registrasi->toArray(),
            'formulir' => $registrasi->formulir?->toArray(),
            'biodata' => $registrasi->biodata?->toArray(),
            'ujian_cbt' => $registrasi->ujianSemua()->get()->toArray(),
            'nilai_quran' => $registrasi->nilaiQuran()->first()?->toArray(),
            'wawancara' => $registrasi->wawancara()->first()?->toArray(),
        ];

        $kunci = preg_replace('/[^A-Za-z0-9\-]+/', '', (string) $registrasi->nomor);
        $path = 'hapus-pendaftar/'.now()->format('Ymd-His').'-'.$kunci.'-'.$registrasi->id.'.json';

        Storage::disk('local')->put(
            $path,
            json_encode($arsip, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        // Berkas media (disk media menyimpan path relatif: spmb-formulir/…, spmb-biodata/…, spmb-bukti/…)
        foreach ([
            $registrasi->formulir?->foto_latar_merah,
            $registrasi->biodata?->foto,
            $registrasi->bukti_transfer,
        ] as $berkas) {
            if (filled($berkas)) {
                Storage::disk('media')->delete($berkas);
            }
        }

        // Relasi dihapus eksplisit (tidak hanya mengandalkan cascade FK).
        $registrasi->formulir()->delete();
        $registrasi->biodata()->delete();
        $registrasi->ujianSemua()->delete();
        $registrasi->nilaiQuran()->delete();
        $registrasi->wawancara()->delete();

        $nomor = $registrasi->nomor;
        $nama = $registrasi->nama_siswa;
        $status = $registrasi->status;

        $registrasi->delete();

        Log::info('SPMB: data pendaftar dihapus', [
            'nomor' => $nomor,
            'nama_siswa' => $nama,
            'status_terakhir' => $status,
            'oleh' => $olehNama ?? $olehId,
            'arsip' => $path,
        ]);

        return $path;
    }
}
