<?php

namespace App\Support;

use App\Models\Undangan;
use App\Models\UndanganKonfirmasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * REKAP KONFIRMASI UNDANGAN GESENTA
 * Satu tempat untuk angka & daftar yang dipakai halaman ikhtisar, CSV, dan cetak.
 */
class RekapUndangan
{
    public static function ringkas(): array
    {
        $hadir = UndanganKonfirmasi::where('status_hadir', 'hadir');
        $tidak = UndanganKonfirmasi::where('status_hadir', 'tidak');

        // "Belum" hanya bermakna untuk undangan PRIBADI (tautan guru diisi banyak orang).
        $belum = Undangan::where('aktif', true)
            ->where('kategori', '!=', 'guru')
            ->whereDoesntHave('konfirmasis')
            ->count();

        return [
            'diundang'      => Undangan::where('aktif', true)->count(),
            'konfirmasi'    => UndanganKonfirmasi::count(),
            'hadir_baris'   => (clone $hadir)->count(),
            'hadir_orang'   => (int) (clone $hadir)->sum('jumlah_hadir'),
            'tidak_baris'   => (clone $tidak)->count(),
            'belum'         => $belum,
        ];
    }

    /** Daftar konfirmasi per status, dengan saringan kategori & pencarian. */
    public static function konfirmasi(string $status, string $kategori = '', string $cari = ''): Collection
    {
        return UndanganKonfirmasi::query()
            ->with('undangan')
            ->where('status_hadir', $status === 'tidak' ? 'tidak' : 'hadir')
            ->when($kategori !== '', fn (Builder $q) => $q->whereHas('undangan', fn (Builder $w) => $w->where('kategori', $kategori)))
            ->when($cari !== '', function (Builder $q) use ($cari) {
                $q->where(function (Builder $w) use ($cari) {
                    $w->where('nama', 'like', "%{$cari}%")
                        ->orWhere('unit', 'like', "%{$cari}%")
                        ->orWhere('pesan', 'like', "%{$cari}%");
                });
            })
            ->orderByRaw("CASE unit WHEN 'KB Arafah' THEN 1 WHEN 'TK Arafah' THEN 2 WHEN 'SD IT Arafah' THEN 3 WHEN 'SMP IT Arafah' THEN 4 ELSE 5 END")
            ->orderBy('nama')
            ->get();
    }

    /** Undangan pribadi yang belum dijawab. */
    public static function belum(string $kategori = '', string $cari = ''): Collection
    {
        return Undangan::query()
            ->where('aktif', true)
            ->where('kategori', '!=', 'guru')
            ->whereDoesntHave('konfirmasis')
            ->when($kategori !== '', fn (Builder $q) => $q->where('kategori', $kategori))
            ->when($cari !== '', fn (Builder $q) => $q->where('nama_tamu', 'like', "%{$cari}%"))
            ->orderBy('nama_tamu')
            ->get();
    }
}
