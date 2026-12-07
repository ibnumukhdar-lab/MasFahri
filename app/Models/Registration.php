<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $fillable = ['nomor', 'kode_tes', 'tahun_ajaran', 'gelombang_id', 'nama_wali', 'nama_siswa', 'jenis_kelamin', 'sekolah_asal', 'kota_asal', 'minat_program', 'whatsapp', 'email', 'catatan', 'status', 'ip', 'pesan_admin', 'bukti_transfer',
        'keputusan_terlewat', 'tes_ikut_jadwal_id', 'keputusan_pada', 'keputusan_oleh', 'jadwal_tes_id'];

    /**
     * Cari pendaftar dari nomor registrasi yang diketik petugas.
     * Menerima "SPMB-2027-0001", "spmb-2027-1", "2027-0001", atau "20270001".
     */
    public static function cariNomor(?string $teks): ?self
    {
        $t = strtoupper(preg_replace('/[\s\.]+/', '', (string) $teks));

        if ($t === '') {
            return null;
        }

        // Buang awalan SPMB yang mungkin ikut diketik, lalu susun ulang bentuk bakunya.
        $t = preg_replace('/^SPMB-?/', '', $t);

        if (preg_match('/^(\d{4})-?(\d{1,6})$/', $t, $m)) {
            $t = 'SPMB-'.$m[1].'-'.str_pad($m[2], 4, '0', STR_PAD_LEFT);
        } else {
            $t = 'SPMB-'.$t;
        }

        return static::query()->whereRaw('UPPER(REPLACE(nomor, \' \', \'\')) = ?', [$t])->first();
    }

    /** Gelombang SPMB tempat pendaftar ini masuk. */
    public function gelombang()
    {
        return $this->belongsTo(SpmbGelombang::class, 'gelombang_id');
    }
    /** Keputusan panitia untuk yang terlewat hari tes. */
    public const KEPUTUSAN_TERLEWAT = [
        'ikut_berikutnya' => 'Ikutkan ke tes berikutnya',
        'tidak_diikutkan' => 'Tidak diikutkan',
    ];

    public const STATUS = ['baru' => 'Belum terverifikasi', 'dihubungi' => 'Sudah dihubungi', 'lengkapi_formulir' => 'Lengkapi formulir', 'tes' => 'Tahap tes', 'diterima' => 'Diterima', 'ditolak' => 'Tidak diterima'];

    /** URL bukti transfer (disk media, folder spmb-bukti). */
    public function getBuktiTransferUrlAttribute(): ?string
    {
        return $this->bukti_transfer ? asset('media/' . $this->bukti_transfer) : null;
    }

    public function biodata()
    {
        return $this->hasOne(\App\Models\SpmbBiodata::class);
    }

    public function formulir()
    {
        return $this->hasOne(\App\Models\SpmbFormulir::class);
    }

    public function ujian()
    {
        return $this->hasOne(\App\Models\SpmbUjian::class);
    }

    /** Semua percobaan CBT — satu siswa bisa mengerjakan beberapa paket (per mapel). */
    public function ujianSemua()
    {
        return $this->hasMany(\App\Models\SpmbUjian::class);
    }

    /**
     * Ringkasan CBT: jumlah paket wajib, yang sudah selesai, sisa, ketuntasan, rata-rata.
     * Dipakai dasbor, halaman tes, pengumuman, dan penjaga status "Diterima".
     */
    public function progresTes(): array
    {
        $wajib = \App\Models\SpmbPaketSoal::query()
            ->where('aktif', true)->where('wajib', true)->pluck('id');

        $selesai = $this->ujianSemua()->where('status', 'selesai')->get()
            ->filter(fn ($u) => $wajib->contains($u->paket_id));

        $kurang = $wajib->diff($selesai->pluck('paket_id'));

        return [
            'total' => $wajib->count(),
            'selesai' => $selesai->count(),
            'kurang' => $kurang->count(),
            'tuntas' => $wajib->count() > 0 && $kurang->isEmpty(),
            'rata' => $selesai->count() ? (int) round($selesai->avg('skor')) : null,
        ];
    }

    public function nilaiQuran()
    {
        return $this->hasOne(\App\Models\SpmbNilaiQuran::class);
    }

    public function wawancara()
    {
        return $this->hasOne(\App\Models\SpmbWawancara::class);
    }

    /** Kode tes 6 karakter (tanpa 0/O/1/I) — gerbang masuk CBT, tercetak di kartu tes. */
    public static function kodeTesBaru(): string
    {
        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $kode = '';
            for ($i = 0; $i < 6; $i++) {
                $kode .= $abjad[random_int(0, strlen($abjad) - 1)];
            }
        } while (static::where('kode_tes', $kode)->exists());

        return $kode;
    }

    /** Pastikan kode tes sudah terbit (dipanggil saat status masuk tahap tes). */
    public function pastikanKodeTes(): string
    {
        if (! $this->kode_tes) {
            $this->kode_tes = static::kodeTesBaru();
            $this->save();
        }

        return $this->kode_tes;
    }

    /** Nomor pendaftaran berurut per tahun ajaran: SPMB-2026-0001 */
    public static function nomorBaru(string $tahunAjaran): string
    {
        $tahun = explode('/', $tahunAjaran)[0] ?: date('Y');
        $urut = static::where('tahun_ajaran', $tahunAjaran)->count() + 1;
        do {
            $nomor = sprintf('SPMB-%s-%04d', $tahun, $urut);
            $ada = static::where('nomor', $nomor)->exists();
            $urut++;
        } while ($ada);
        return $nomor;
    }

    protected function casts(): array
    {
        return [
            'keputusan_pada' => 'datetime',
        ];
    }

    /** Gelombang efektif: kolom gelombang, atau gelombang yang berjalan/berikutnya. */
    public function gelombangEfektif(): ?\App\Models\SpmbGelombang
    {
        return $this->gelombang
            ?? \App\Models\SpmbGelombang::berjalan($this->tahun_ajaran)
            ?? \App\Models\SpmbGelombang::berikutnya($this->tahun_ajaran);
    }

    /** @var array<int, \Illuminate\Support\Collection> cache jadwal per gelombang (hindari N+1). */
    protected static array $cacheJadwal = [];

    /** Buang cache jadwal (dipanggil saat jadwal tes berubah / saat pengujian). */
    public static function lupakanCacheJadwal(): void
    {
        self::$cacheJadwal = [];
    }

    /** Semua jadwal tes aktif milik gelombang efektif, urut tanggal & jam. */
    public function jadwalGelombang(): \Illuminate\Support\Collection
    {
        $gelombang = $this->gelombangEfektif();

        if (! $gelombang) {
            return collect();
        }

        return self::$cacheJadwal[$gelombang->id] ??= \App\Models\SpmbJadwalTes::query()
            ->where('gelombang_id', $gelombang->id)
            ->where('aktif', true)
            ->orderBy('tanggal')->orderBy('jam_mulai')
            ->get();
    }

    /** Hari-hari tes akademik gelombang efektif: ['Y-m-d' => jadwal pertama hari itu]. */
    public function hariTesAkademik(): \Illuminate\Support\Collection
    {
        return $this->jadwalGelombang()
            ->where('jenis', 'akademik')
            ->filter(fn ($j) => (bool) $j->tanggal)
            ->keyBy(fn ($j) => $j->tanggal->toDateString())
            ->sortKeys();
    }

    /** Jadwal tes akademik berikutnya (tanggal >= hari ini). */
    public function jadwalTesBerikut(): ?\App\Models\SpmbJadwalTes
    {
        $hariIni = now()->toDateString();

        return $this->hariTesAkademik()
            ->first(fn ($j, $tanggal) => $tanggal >= $hariIni);
    }

    /**
     * Hari tes yang DITETAPKAN panitia untuk pendaftar ini (null = otomatis,
     * mengikuti hari tes akademik terdekat).
     */
    public function jadwalDitetapkan()
    {
        return $this->belongsTo(SpmbJadwalTes::class, 'jadwal_tes_id');
    }

    /** Hari tes yang berlaku: yang ditetapkan panitia, atau otomatis hari terdekat. */
    public function hariTesEfektif(): ?\App\Models\SpmbJadwalTes
    {
        return $this->jadwalDitetapkan ?: $this->jadwalTesBerikut() ?: $this->hariTesAkademik()->last();
    }

    /** Label ringkas untuk tabel/panel: tanggal hari tes + sumbernya. */
    public function getHariTesLabelAttribute(): ?string
    {
        $jadwal = $this->hariTesEfektif();

        if (! $jadwal?->tanggal) {
            return null;
        }

        return $jadwal->tanggal->locale('id')->translatedFormat('j M Y')
            .($this->jadwal_tes_id ? ' (ditetapkan)' : ' (otomatis)');
    }

    /** Jadwal hari tes yang dipilih panitia bila pendaftar diikutkan ke tes berikutnya. */
    public function jadwalIkut(): ?\App\Models\SpmbJadwalTes
    {
        return $this->tes_ikut_jadwal_id
            ? \App\Models\SpmbJadwalTes::find($this->tes_ikut_jadwal_id)
            : null;
    }

    /** Paket wajib untuk gelombangnya sudah tuntas semua? */
    public function tuntasTesGelombang(): bool
    {
        $paketIds = \App\Models\SpmbPaketSoal::untukPendaftar($this)->pluck('id');

        if ($paketIds->isEmpty()) {
            return false;
        }

        $selesai = $this->ujianSemua()->where('status', 'selesai')->pluck('paket_id');

        return $paketIds->diff($selesai)->isEmpty();
    }

    /** Hari tes akademik terakhir yang sudah LEWAT padahal paketnya belum tuntas. */
    public function terlewatHariTes(): ?\App\Models\SpmbJadwalTes
    {
        $hariIni = now()->toDateString();

        $lewat = $this->hariTesAkademik()
            ->filter(fn ($j, $tanggal) => $tanggal < $hariIni)
            ->last();

        if (! $lewat || $this->tuntasTesGelombang()) {
            return null;
        }

        return $lewat;
    }

    /** Menunggu keputusan panitia (terlewat & belum diputuskan). */
    public function menungguKeputusanTes(): bool
    {
        return $this->terlewatHariTes() !== null && ! $this->keputusan_terlewat;
    }

    /** Hari ini (tanggal) adalah hari tes gelombangnya? */
    public function hariIniHariTes(): bool
    {
        return $this->hariTesAkademik()->has(now()->toDateString());
    }

    /** Hari ini adalah HARI TES SUSULAN yang ditetapkan panitia untuk pendaftar ini. */
    public function susulanHariIni(): bool
    {
        $ikut = $this->jadwalIkut();

        return $this->keputusan_terlewat === 'ikut_berikutnya'
            && $ikut
            && $ikut->tanggal?->toDateString() === now()->toDateString();
    }

    /** Pendaftar boleh mengerjakan tes hari ini — hari tes biasa atau hari tes susulan. */
    public function bolehTesHariIni(): bool
    {
        return $this->hariIniHariTes() || $this->susulanHariIni();
    }

    /** Label ringkas status tes untuk tabel/kartu. */
    public function getStatusTesAttribute(): string
    {
        $terlewat = $this->terlewatHariTes();

        if ($terlewat) {
            if ($this->keputusan_terlewat === 'ikut_berikutnya') {
                $ikut = $this->jadwalIkut();

                return 'Tes susulan'.($ikut?->tanggal ? ' · '.$ikut->tanggal->locale('id')->translatedFormat('j M Y') : '');
            }

            if ($this->keputusan_terlewat === 'tidak_diikutkan') {
                return 'Tidak diikutkan';
            }

            return 'Terlewat · perlu keputusan';
        }

        if ($this->tuntasTesGelombang()) {
            return 'Tes akademik selesai';
        }

        if ($this->hariIniHariTes()) {
            return 'Hari tes hari ini';
        }

        return 'Belum hari tes';
    }
}
