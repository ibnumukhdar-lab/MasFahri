<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Konfirmasi kehadiran Reuni Alumni SMA IT Arafah (Palangka Raya).
 * Data diisi alumni lewat halaman publik /reuni-alumni (tanpa akun).
 */
class ReuniKonfirmasi extends Model
{
    protected $table = 'reuni_konfirmasi';

    protected $fillable = [
        'kode', 'nama', 'whatsapp', 'angkatan', 'jumlah_orang', 'catatan', 'hadir_pada', 'ip',
    ];

    protected function casts(): array
    {
        return ['hadir_pada' => 'datetime'];
    }

    /** Kode konfirmasi berurut: REUNI-2026-0001 */
    public static function kodeBaru(): string
    {
        $urut = static::count() + 1;

        do {
            $kode = 'REUNI-2026-'.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
            $urut++;
        } while (static::where('kode', $kode)->exists());

        return $kode;
    }

    /** Total orang yang akan hadir (akumulasi jumlah_orang). */
    public static function totalOrang(): int
    {
        return (int) static::sum('jumlah_orang');
    }

    public function sudahHadir(): bool
    {
        return $this->hadir_pada !== null;
    }
}
