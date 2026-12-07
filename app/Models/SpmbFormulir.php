<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpmbFormulir extends Model
{
    protected $table = 'spmb_formulir';

    protected $fillable = [
        'registration_id', 'nama_panggilan', 'nisn', 'nik', 'tempat_lahir', 'tanggal_lahir',
        'golongan_darah', 'suku_bangsa', 'anak_ke', 'dari_bersaudara',
        'alamat_jalan', 'kelurahan', 'kecamatan', 'alamat_ortu',
        'ayah_nama', 'ayah_ttl', 'ayah_pendidikan', 'ayah_pekerjaan', 'ayah_penghasilan', 'ayah_telepon',
        'ibu_nama', 'ibu_ttl', 'ibu_pendidikan', 'ibu_pekerjaan', 'ibu_penghasilan', 'ibu_telepon',
        'foto_latar_merah', 'disimpan_pada', 'terkirim_pada',
        'petugas_id', 'petugas_nama', 'petugas_pada', 'diserahkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'disimpan_pada' => 'datetime',
            'terkirim_pada' => 'datetime',
            'petugas_pada' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** URL publik pas foto latar merah (disk media). */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto_latar_merah ? asset('media/' . $this->foto_latar_merah) : null;
    }

    /** Apakah formulir diserahkan oleh panitia (bukan pendaftar sendiri)? */
    public function getDiserahkanPanitiaAttribute(): bool
    {
        return $this->diserahkan_oleh === 'panitia';
    }

    /** Kalimat jejak petugas untuk panel & dasbor, mis. "Nama · 7 Desember 2026 · 10.15". */
    public function getJejakPetugasAttribute(): ?string
    {
        if (! $this->petugas_nama && ! $this->petugas_pada) {
            return null;
        }

        return trim(($this->petugas_nama ?: 'Panitia')
            .($this->petugas_pada ? ' · '.$this->petugas_pada->locale('id')->translatedFormat('j F Y · H.i') : ''));
    }
}
