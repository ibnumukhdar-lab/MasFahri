<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris konfirmasi kehadiran.
 * Untuk undangan pribadi: satu baris per undangan (nama dari record).
 * Untuk undangan umum (guru): banyak baris, tiap pengisi menuliskan nama + unit.
 */
class UndanganKonfirmasi extends Model
{
    protected $table = 'undangan_konfirmasis';

    protected $guarded = ['id'];

    protected $casts = [
        'jumlah_hadir' => 'integer',
    ];

    public const UNIT = [
        'KB Arafah'      => 'KB Arafah',
        'TK Arafah'      => 'TK Arafah',
        'SD IT Arafah'   => 'SD IT Arafah',
        'SMP IT Arafah'  => 'SMP IT Arafah',
    ];

    public function undangan()
    {
        return $this->belongsTo(Undangan::class, 'undangan_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status_hadir === 'tidak' ? 'Tidak hadir' : 'Hadir';
    }
}
