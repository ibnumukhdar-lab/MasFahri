<?php

namespace App\Support;

use App\Models\Registration;
use App\Models\SpmbGelombang;
use Illuminate\Support\Collection;

/**
 * Peserta tes per HARI TES.
 *
 * Peserta = pendaftar yang sudah masuk tahap tes (status `tes` atau `diterima`) pada
 * gelombang tersebut — mereka masuk otomatis begitu formulir diserahkan (oleh wali
 * maupun oleh panitia). Tidak ada tabel peserta terpisah: keanggotaan dibaca dari
 * status pendaftar supaya tidak ada data ganda yang bisa berbeda.
 *
 * Penempatan peserta ke hari tes:
 *   1. punya jadwal tes susulan (registrations.tes_ikut_jadwal_id) → hari itu;
 *   2. sudah pernah mengerjakan CBT → hari dari paket terakhir yang dikerjakan;
 *   3. belum mengerjakan apa pun → hari tes AKADEMIK berikutnya (atau hari akademik
 *      terakhir bila seluruh hari tes sudah lewat).
 */
class PesertaTes
{
    /**
     * Ringkasan angka gelombang: pendaftar, formulir lengkap, peserta, progres CBT.
     *
     * @return array{pendaftar: int, formulir_lengkap: int, peserta: int, selesai: int, belum: int}
     */
    /** @var array<int, array<string, int>> cache ringkasan per gelombang (hindari query berulang). */
    private static array $cacheRingkas = [];

    /** Buang cache ringkasan (dipakai setelah data berubah / saat pengujian). */
    public static function lupakanCache(): void
    {
        self::$cacheRingkas = [];
    }

    public static function ringkas(SpmbGelombang $gelombang): array
    {
        if (isset(self::$cacheRingkas[$gelombang->id])) {
            return self::$cacheRingkas[$gelombang->id];
        }

        $peserta = self::peserta($gelombang);
        $selesai = $peserta->filter(fn (Registration $r): bool => $r->tuntasTesGelombang())->count();

        return self::$cacheRingkas[$gelombang->id] = [
            'pendaftar' => self::queryPendaftar($gelombang)->count(),
            'formulir_lengkap' => self::queryPendaftar($gelombang)
                ->whereHas('formulir', fn ($q) => $q->whereNotNull('terkirim_pada'))
                ->count(),
            'peserta' => $peserta->count(),
            'selesai' => $selesai,
            'belum' => $peserta->count() - $selesai,
        ];
    }

    /**
     * Dasar query pendaftar gelombang.
     *
     * Data lama banyak yang `gelombang_id`-nya KOSONG padahal sudah terverifikasi.
     * Supaya peserta tidak "hilang" dari halaman ini, pendaftar tanpa gelombang
     * ikut dihitung bila gelombang ini yang efektif untuk tahun ajarannya —
     * aturan yang sama dengan `Registration::gelombangEfektif()`.
     */
    public static function queryPendaftar(SpmbGelombang $gelombang): \Illuminate\Database\Eloquent\Builder
    {
        $efektif = (SpmbGelombang::berjalan($gelombang->tahun_ajaran)
            ?? SpmbGelombang::berikutnya($gelombang->tahun_ajaran))?->id;

        return Registration::query()
            ->where('tahun_ajaran', $gelombang->tahun_ajaran)
            ->where(function ($q) use ($gelombang, $efektif): void {
                $q->where('gelombang_id', $gelombang->id);

                if ((int) $efektif === (int) $gelombang->id) {
                    $q->orWhereNull('gelombang_id');
                }
            });
    }

    /** Semua peserta gelombang (status tahap tes / sudah diterima). */
    public static function peserta(SpmbGelombang $gelombang): Collection
    {
        return self::queryPendaftar($gelombang)
            ->whereIn('status', ['tes', 'diterima'])
            ->with('gelombang')
            ->orderBy('nama_siswa')
            ->get();
    }

    /**
     * Peserta dikelompokkan per hari tes.
     *
     * @return array<int, array{tanggal: ?string, jadwal: Collection, peserta: Collection, selesai: int, belum: int, susulan: Collection}>
     */
    public static function perHari(SpmbGelombang $gelombang): array
    {
        $jadwalPerHari = $gelombang->jadwalPerHari();

        if ($jadwalPerHari->isEmpty()) {
            return [];
        }

        $hari = $jadwalPerHari->keys()->map(fn ($k) => (string) $k)->values()->all();

        $hariAkademik = $jadwalPerHari
            ->filter(fn (Collection $baris): bool => $baris->contains('jenis', 'akademik'))
            ->keys()->map(fn ($k) => (string) $k)->sort()->values();

        // Hari tujuan bagi peserta yang belum pernah mengerjakan apa pun.
        $hariIni = now()->toDateString();
        $tujuanDefault = $hariAkademik->first(fn (string $t): bool => $t !== 'menyusul' && $t >= $hariIni)
            ?? $hariAkademik->last()
            ?? ($hari[0] ?? null);

        $kelompok = [];
        $sudahMasuk = [];

        foreach (self::peserta($gelombang) as $r) {
            $tanggal = self::hariPeserta($r, $hari, $tujuanDefault);
            $kelompok[$tanggal][] = $r;
            $sudahMasuk[$r->id] = true;
        }

        // Peserta gelombang LAIN yang dipindahkan ke salah satu jadwal gelombang ini (tes susulan).
        $jadwalGelombang = $gelombang->jadwalTes()->get();
        $susulan = Registration::query()
            ->whereIn('tes_ikut_jadwal_id', $jadwalGelombang->pluck('id'))
            ->with('gelombang')
            ->get();

        foreach ($susulan as $r) {
            if (isset($sudahMasuk[$r->id])) {
                continue;
            }

            $jadwal = $jadwalGelombang->firstWhere('id', $r->tes_ikut_jadwal_id);
            $tanggal = $jadwal?->tanggal?->toDateString();

            if ($tanggal !== null) {
                $kelompok[$tanggal][] = $r;
                $sudahMasuk[$r->id] = true;
            }
        }

        $hasil = [];

        foreach ($jadwalPerHari as $tanggal => $baris) {
            $kunci = (string) $tanggal;
            $daftar = collect($kelompok[$kunci] ?? [])->sortBy('nama_siswa')->values();

            $hasil[] = [
                'tanggal' => $kunci === 'menyusul' ? null : $kunci,
                'jadwal' => $baris,
                'peserta' => $daftar,
                'selesai' => $daftar->filter(fn (Registration $r): bool => $r->tuntasTesGelombang())->count(),
                'belum' => $daftar->filter(fn (Registration $r): bool => ! $r->tuntasTesGelombang())->count(),
                'susulan' => $daftar->filter(fn (Registration $r): bool => (int) $r->gelombang_id !== (int) $gelombang->id)->values(),
            ];
        }

        return $hasil;
    }

    /**
     * Hari tes tempat seorang peserta terdata.
     *
     * @param  array<int, string>  $hari
     */
    public static function hariPeserta(Registration $registrasi, array $hari, ?string $tujuanDefault): ?string
    {
        // 1. Hari tes yang DITETAPKAN panitia selalu menang.
        $ditetapkan = $registrasi->jadwalDitetapkan?->tanggal?->toDateString();

        if ($ditetapkan && in_array($ditetapkan, $hari, true)) {
            return $ditetapkan;
        }

        $susulan = $registrasi->jadwalIkut()?->tanggal?->toDateString();

        if ($susulan && in_array($susulan, $hari, true)) {
            return $susulan;
        }

        $terakhir = $registrasi->ujianSemua()
            ->with('paket.jadwalTes')
            ->get()
            ->map(fn ($u) => $u->paket?->jadwalTes?->tanggal?->toDateString())
            ->filter()
            ->sort()
            ->last();

        if ($terakhir && in_array($terakhir, $hari, true)) {
            return $terakhir;
        }

        return $tujuanDefault;
    }
}
