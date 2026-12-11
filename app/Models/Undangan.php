<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * TAMU UNDANGAN GESENTA 2026.
 * Setiap tamu punya tautan pribadi /undangan/gesenta:<slug> yang dibagikan
 * panitia lewat WhatsApp; tautan itu yang membuka halaman undangan atas namanya.
 */
class Undangan extends Model
{
    protected $table = 'undangans';

    protected $guarded = ['id'];

    protected $casts = [
        'aktif'        => 'boolean',
        'umum'         => 'boolean',
        'dibuka'       => 'integer',
        'dibuka_pada'  => 'datetime',
        'jumlah_orang' => 'integer',
        'jumlah_hadir' => 'integer',
    ];

    public const STATUS = [
        'belum' => 'Belum mengonfirmasi',
        'hadir' => 'Hadir',
        'tidak' => 'Tidak hadir',
    ];

    public const KATEGORI = [
        'orang_tua' => 'Orang Tua / Wali',
        'guru'      => 'Guru / Pegawai',
        'tamu'      => 'Tamu Undangan',
        'alumni'    => 'Alumni',
        'lain'      => 'Lainnya',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $u) {
            if (blank($u->slug)) {
                $u->slug = self::slugUnik((string) $u->nama_tamu);
            }
        });

        // Kategori Guru/Pegawai = tautan umum (banyak pengisi). Kolom `umum`
        // disimpan sebagai cermin kategori supaya konsisten di semua tempat.
        static::saving(function (self $u) {
            $u->umum = $u->kategori === 'guru';
        });

        static::updating(function (self $u) {
            // Nama berubah dan slug masih slug lama (belum disunting manual) → ikut berubah.
            if ($u->isDirty('nama_tamu') && ! $u->isDirty('slug')) {
                $u->slug = self::slugUnik((string) $u->nama_tamu, $u->id);
            }
        });
    }

    /** Slug unik dari nama tamu; tambah -2, -3, … bila sudah dipakai. */
    public static function slugUnik(string $nama, ?int $kecualiId = null): string
    {
        $dasar = Str::slug($nama) ?: 'tamu';
        $slug = $dasar;
        $n = 1;

        while (static::where('slug', $slug)->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))->exists()) {
            $slug = $dasar . '-' . (++$n);
        }

        return $slug;
    }

    /** Tautan yang dibagikan ke tamu (bentuk yang diminta pemilik: gesenta:nama). */
    public function getTautanAttribute(): string
    {
        return url('/undangan/gesenta:' . $this->slug);
    }

    /** Isi pesan WhatsApp untuk tamu ini (placeholder config sudah diisi). */
    public function pesanWa(): string
    {
        return str_replace(
            ['{nama}', '{hari}', '{waktu}', '{lokasi}', '{tautan}'],
            [$this->nama_tamu, config('gesenta.hari'), config('gesenta.waktu'), config('gesenta.lokasi'), $this->tautan],
            (string) config('gesenta.pesan_wa')
        );
    }

    /** Tautan WhatsApp langsung ke nomor tamu — null bila nomor belum diisi. */
    public function getTautanWaAttribute(): ?string
    {
        $nomor = preg_replace('/\D/', '', (string) $this->wa);

        if ($nomor === '') {
            return null;
        }

        if (str_starts_with($nomor, '0')) {
            $nomor = '62' . substr($nomor, 1);
        }

        return 'https://wa.me/' . $nomor . '?text=' . rawurlencode($this->pesanWa());
    }

    /**
     * Skrip tombol "Salin teks undangan".
     * Teks dikirim base64 supaya aman ditempel di atribut HTML (tanda kutip di
     * pesan tidak merusak x-on:click — pernah merusak seluruh kalimat).
     */
    public function skripSalinTeks(): string
    {
        $b64 = base64_encode($this->pesanWa());

        return "(function(){"
            . "var t=new TextDecoder().decode(Uint8Array.from(atob('{$b64}'),function(c){return c.charCodeAt(0);}));"
            . "function fb(){var a=document.createElement('textarea');a.value=t;a.setAttribute('readonly','');"
            . "a.style.position='fixed';a.style.top='-1000px';document.body.appendChild(a);a.select();"
            . "try{document.execCommand('copy');}catch(e){}document.body.removeChild(a);}"
            . "if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t).catch(fb);}else{fb();}"
            . "if(window.FilamentNotification){new FilamentNotification().title('Teks undangan disalin').success().send();}"
            . "})()";
    }

    /** Tautan "bagikan" WhatsApp tanpa nomor tujuan — panitia memilih kontak sendiri. */
    public function getTautanWaUmumAttribute(): string
    {
        return 'https://wa.me/?text=' . rawurlencode($this->pesanWa());
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status_hadir] ?? self::STATUS['belum'];
    }

    /**
     * Apakah tautan ini diisi banyak orang (butuh nama + unit pengisi)?
     * Berlaku untuk KATEGORI GURU/PEGAWAI (satu tautan dipakai banyak orang);
     * `umum` tetap dipertahankan sebagai penanda teknis/ cadangan.
     */
    public function butuhDataPengisi(): bool
    {
        return $this->kategori === 'guru' || (bool) $this->umum;
    }

    public function konfirmasis()
    {
        return $this->hasMany(UndanganKonfirmasi::class, 'undangan_id');
    }

    /** Ringkasan konfirmasi untuk halaman publik (tanpa nama). */
    public function jumlahHadir(): int
    {
        return (int) $this->konfirmasis()->where('status_hadir', 'hadir')->count();
    }

    public function jumlahOrangHadir(): int
    {
        return (int) $this->konfirmasis()->where('status_hadir', 'hadir')->sum('jumlah_hadir');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }

    public function sudahKonfirmasi(): bool
    {
        return in_array($this->status_hadir, ['hadir', 'tidak'], true);
    }
}
