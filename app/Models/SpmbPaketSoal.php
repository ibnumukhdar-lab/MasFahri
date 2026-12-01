<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpmbPaketSoal extends Model
{
    protected $table = 'spmb_paket_soal';

    protected $fillable = ['judul', 'mata_pelajaran', 'deskripsi', 'durasi_menit', 'urutan', 'wajib', 'kkm', 'tanggal_tes', 'jadwal_tes_id', 'mulai_pada', 'selesai_pada', 'aktif'];

    protected $casts = [
        'tanggal_tes' => 'date',
        'mulai_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'aktif' => 'boolean',
        'wajib' => 'boolean',
    ];

    public function soal(): HasMany
    {
        return $this->hasMany(SpmbSoal::class, 'paket_id')->orderBy('urut')->orderBy('id');
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(SpmbUjian::class, 'paket_id');
    }

    /** Jadwal tes masuk pada gelombang SPMB yang mengatur paket ini (opsional). */
    public function jadwalTes(): BelongsTo
    {
        return $this->belongsTo(SpmbJadwalTes::class, 'jadwal_tes_id');
    }

    /**
     * Paket yang ditautkan ke jadwal gelombang SELALU mengikuti tanggal & jam
     * jadwal itu — satu sumber tanggal, tidak mungkin berbeda dengan halaman /spmb.
     */
    protected static function booted(): void
    {
        static::saving(function (self $paket) {
            if (! $paket->jadwal_tes_id) {
                return;
            }

            $jadwal = SpmbJadwalTes::find($paket->jadwal_tes_id);
            if (! $jadwal) {
                return;
            }

            [$mulai, $selesai] = $jadwal->jendela();
            $paket->tanggal_tes = $jadwal->tanggal;
            $paket->mulai_pada = $mulai;
            $paket->selesai_pada = $selesai;
        });
    }

    /** Paket yang boleh dikerjakan sekarang (aktif + dalam jadwal). */
    public static function terbuka(): ?self
    {
        return static::tersedia()->first();
    }

    /**
     * Apakah paket ini sedang dalam jendela jadwal & aktif — gerbang CBT.
     *
     * Aturan (1 Des 2026): paket yang DITAUTKAN ke jadwal gelombang mengikuti
     * jam jadwal itu; paket tanpa tautan WAJIB punya jendela sendiri. Paket yang
     * tidak punya jadwal sama sekali dianggap BELUM dibuka (dulu justru selalu
     * terbuka — tes muncul sebelum hari tes).
     */
    public function dalamJadwal(): bool
    {
        if (! $this->aktif) {
            return false;
        }

        $kini = now();

        if ($this->jadwal_tes_id) {
            $jadwal = $this->jadwalTes;

            if (! $jadwal || ! $jadwal->aktif) {
                return false;
            }

            [$mulai, $selesai] = $jadwal->jendela();

            if (! $mulai || ! $selesai) {
                return false;
            }

            return $kini->betweenIncluded(\Illuminate\Support\Carbon::parse($mulai), \Illuminate\Support\Carbon::parse($selesai));
        }

        if (! $this->mulai_pada || ! $this->selesai_pada) {
            return false;
        }

        return $this->mulai_pada <= $kini && $this->selesai_pada >= $kini;
    }

    /**
     * Gelombang pendaftar; bila kolomnya kosong (data lama), pakai gelombang
     * yang sedang/akan berjalan pada tahun ajarannya supaya tes TETAP terikat jadwal.
     */
    public static function gelombangPendaftar(\App\Models\Registration $r): ?SpmbGelombang
    {
        return $r->gelombang
            ?? SpmbGelombang::berjalan($r->tahun_ajaran)
            ?? SpmbGelombang::berikutnya($r->tahun_ajaran);
    }

    /**
     * Paket wajib yang relevan bagi seorang pendaftar, mengikuti GELOMBANG-nya:
     * hanya paket yang tertaut ke jadwal tes gelombang itu. Bila gelombang belum
     * punya jadwal, dipakai paket manual (tanpa tautan) sebagai cadangan.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function untukPendaftar(\App\Models\Registration $r): \Illuminate\Support\Collection
    {
        $gelombang = self::gelombangPendaftar($r);

        $jadwalIds = $gelombang
            ? SpmbJadwalTes::query()->where('gelombang_id', $gelombang->id)->where('aktif', true)->pluck('id')
            : collect();

        $q = static::query()->where('aktif', true)->where('wajib', true);

        if ($jadwalIds->isNotEmpty()) {
            $q->whereIn('jadwal_tes_id', $jadwalIds);
        } else {
            $q->whereNull('jadwal_tes_id');
        }

        return $q->with('jadwalTes')->orderBy('urutan')->orderBy('id')->get();
    }

    /**
     * Jadwal tes akademik gelombang pendaftar (untuk label "belum waktunya").
     */
    public static function jadwalAkademik(\App\Models\Registration $r): \Illuminate\Support\Collection
    {
        $gelombang = self::gelombangPendaftar($r);

        if (! $gelombang) {
            return collect();
        }

        return SpmbJadwalTes::query()
            ->where('gelombang_id', $gelombang->id)
            ->where('aktif', true)
            ->where('jenis', 'akademik')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();
    }

    /** Semua paket yang bisa dikerjakan sekarang (satu hari bisa beberapa mata pelajaran). */
    public static function tersedia(): \Illuminate\Support\Collection
    {
        return static::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->with('jadwalTes')
            ->get()
            ->filter(fn (self $paket): bool => $paket->dalamJadwal())
            ->values();
    }

    public function getJadwalAttribute(): string
    {
        if (! $this->mulai_pada && ! $this->selesai_pada) {
            return 'Selama tes dibuka panitia';
        }

        $fmt = fn ($d) => $d?->translatedFormat('d M Y H:i') ?? '…';

        return $fmt($this->mulai_pada).' — '.$fmt($this->selesai_pada);
    }
}
