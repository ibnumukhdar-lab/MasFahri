<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu jadwal tes masuk pada sebuah gelombang SPMB.
 * Boleh banyak per gelombang (mis. TPA pagi, BTQ siang, wawancara esok hari).
 */
class SpmbJadwalTes extends Model
{
    protected $table = 'spmb_jadwal_tes';

    /** Jenis jadwal → label & ikon tampilan. */
    public const JENIS = [
        'akademik' => 'Tes akademik (CBT)',
        'btq' => 'Baca Tulis Al-Qur\'an',
        'wawancara' => 'Wawancara',
        'lain' => 'Lainnya',
    ];

    protected $fillable = [
        'gelombang_id', 'jenis', 'nama', 'tanggal', 'jam_mulai', 'jam_selesai',
        'tempat', 'keterangan', 'urut', 'aktif',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'aktif' => 'boolean',
        'urut' => 'integer',
    ];

    /** Nama baku tiap tahapan saat dibuat otomatis. */
    public const NAMA = [
        'akademik' => 'Tes Potensi Akademik & Minat Bakat',
        'btq' => "Baca Tulis Al-Qur'an",
        'wawancara' => 'Wawancara minat & bakat',
        'lain' => 'Kegiatan lain',
    ];

    public const KETERANGAN = [
        'akademik' => 'Dikerjakan daring (CBT) di perangkat masing-masing.',
        'btq' => 'Praktik membaca, menulis, dan hafalan bersama penguji.',
        'wawancara' => 'Wawancara bersama pendidik.',
        'lain' => null,
    ];

    public const URUT = ['akademik' => 1, 'btq' => 2, 'wawancara' => 3, 'lain' => 4];

    /**
     * SIMPAN SATU HARI TES: tanggal + centang tahapan yang dilaksanakan.
     * Dipakai tombol di kepala halaman gelombang DAN di daftar hari tes —
     * satu sumber logika supaya hasilnya selalu sama.
     *
     * @param  array<int,string>  $jenis
     * @return array{dibuat:int,diperbarui:int,dicabut:int}
     */
    public static function simpanHariTes(SpmbGelombang $gelombang, string $tanggal, array $jenis, ?string $tempat = null, bool $aktif = true): array
    {
        $pilih = collect($jenis);
        $ada = $gelombang->jadwalTes()->whereDate('tanggal', $tanggal)->get()->keyBy('jenis');
        $dibuat = 0;
        $diperbarui = 0;
        $dicabut = 0;

        foreach ($pilih as $j) {
            $baris = $ada[$j] ?? null;

            if ($baris) {
                $baris->update([
                    'aktif'      => $aktif,
                    'tempat'     => $tempat ?: $baris->tempat,
                    'jam_mulai'  => null,
                    'jam_selesai' => null,
                ]);
                $diperbarui++;

                continue;
            }

            $gelombang->jadwalTes()->create([
                'jenis'      => $j,
                'nama'       => self::NAMA[$j] ?? ucfirst($j),
                'tanggal'    => $tanggal,
                'jam_mulai'  => null,
                'jam_selesai' => null,
                'tempat'     => $tempat ?: null,
                'keterangan' => self::KETERANGAN[$j] ?? null,
                'urut'       => self::URUT[$j] ?? 9,
                'aktif'      => $aktif,
            ]);
            $dibuat++;
        }

        // Tahapan yang tidak dicentang: hapus bila belum dipakai paket,
        // kalau sudah tertaut paket cukup dinonaktifkan (riwayat aman).
        foreach ($ada as $j => $baris) {
            if ($pilih->contains($j)) {
                continue;
            }

            if ($baris->paket()->exists()) {
                $baris->update(['aktif' => false]);
            } else {
                $baris->delete();
            }
            $dicabut++;
        }

        return compact('dibuat', 'diperbarui', 'dicabut');
    }

    protected static function booted(): void
    {
        $bersihkan = fn () => \App\Models\Registration::lupakanCacheJadwal();

        static::saved($bersihkan);
        static::deleted($bersihkan);
    }

    public function gelombang(): BelongsTo
    {
        return $this->belongsTo(SpmbGelombang::class, 'gelombang_id');
    }

    public function paket(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SpmbPaketSoal::class, 'jadwal_tes_id');
    }

    /** "Senin, 14 Desember 2026 · 08.00–10.00" */
    public function getWaktuLabelAttribute(): string
    {
        $teks = $this->tanggal
            ? $this->tanggal->locale('id')->translatedFormat('l, j F Y')
            : 'Tanggal menyusul';

        $jam = $this->jamLabel();

        return $jam ? $teks.' · '.$jam : $teks;
    }

    /** "08.00–10.00" (null bila jam belum diisi). */
    public function jamLabel(): ?string
    {
        $mulai = $this->jam_mulai ? substr((string) $this->jam_mulai, 0, 5) : null;
        $selesai = $this->jam_selesai ? substr((string) $this->jam_selesai, 0, 5) : null;

        return match (true) {
            $mulai && $selesai => str_replace(':', '.', $mulai).'–'.str_replace(':', '.', $selesai),
            $mulai => str_replace(':', '.', $mulai).' WIB',
            default => null,
        };
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    /** Awal & akhir jendela pengerjaan (dipakai paket CBT yang ditautkan). */
    public function jendela(): array
    {
        $tanggal = $this->tanggal?->toDateString();

        if (! $tanggal) {
            return [null, null];
        }

        $mulai = $this->jam_mulai ? $tanggal.' '.$this->jam_mulai : $tanggal.' 00:00:00';
        $selesai = $this->jam_selesai ? $tanggal.' '.$this->jam_selesai : $tanggal.' 23:59:59';

        return [$mulai, $selesai];
    }
}
