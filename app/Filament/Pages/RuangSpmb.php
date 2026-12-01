<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Ruang panitia SPMB: satu halaman kerja di /kelola/spmb.
 *
 * Dibuat karena panitia terbiasa membuka alamat ini (dulu 404, sehingga
 * seolah "data peserta tidak muncul"). Isinya: ringkasan jumlah pendaftar
 * per status, pencarian cepat nama/nomor pendaftaran, daftar pendaftar
 * terbaru, dan pintasan ke SELURUH fitur SPMB. Terbuka untuk semua peran
 * panel — data SPMB tidak dibatasi per peran.
 */
class RuangSpmb extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Ruang SPMB';

    protected static ?string $title = 'Ruang Panitia SPMB';

    protected static ?string $slug = 'spmb';

    protected static string|UnitEnum|null $navigationGroup = 'Penerimaan SPMB';

    protected static ?int $navigationSort = -1;

    protected string $view = 'filament.pages.ruang-spmb';

    /** Kata kunci pencarian nama siswa / wali / nomor pendaftaran (bisa lewat ?cari=). */
    #[Url(as: 'cari')]
    public string $cari = '';

    public function getSubheading(): ?string
    {
        return null;
    }

    /** Judul sudah ada di kartu navy (hero) — jangan tampilkan dua kali. */
    public function getHeading(): \Illuminate\Contracts\Support\Htmlable|string|null
    {
        return null;
    }

    /** Hitungan pendaftar per status (0 untuk status yang belum ada). */
    protected function hitungPerStatus(): array
    {
        $n = Registration::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status')
            ->all();

        $hasil = [];
        foreach (array_keys(Registration::STATUS) as $kunci) {
            $hasil[$kunci] = (int) ($n[$kunci] ?? 0);
        }

        return $hasil;
    }

    /** Gelombang yang sedang/akan berjalan untuk tahun ajaran terakhir. */
    protected function gelombangAktif(): ?SpmbGelombang
    {
        $tahun = Registration::query()->orderByDesc('id')->value('tahun_ajaran');
        $tahun = $tahun ?: '2027/2028';

        return SpmbGelombang::berjalan($tahun)
            ?? SpmbGelombang::berikutnya($tahun)
            ?? SpmbGelombang::untukTahun($tahun)->sortByDesc('mulai')->first();
    }

    protected function getViewData(): array
    {
        $status = $this->hitungPerStatus();
        $total = array_sum($status);

        $gelombang = $this->gelombangAktif();

        // Hari tes berikutnya (tanggal >= hari ini), kalau tidak ada pakai hari pertama.
        $hariTes = null;
        if ($gelombang) {
            $perHari = $gelombang->jadwalPerHari();
            $kunci = $perHari->keys()->first(fn ($k) => $k !== 'menyusul' && $k >= now()->toDateString());
            $kunci ??= $perHari->keys()->first(fn ($k) => $k !== 'menyusul');
            if ($kunci) {
                $hariTes = [
                    'tanggal' => $perHari[$kunci]->first()?->tanggal,
                    'tahapan' => $perHari[$kunci]->map(fn ($j) => trim(($j->jamLabel() ? $j->jamLabel().' ' : '').$j->nama))->all(),
                ];
            }
        }

        $cari = trim($this->cari);
        $daftar = Registration::query()
            ->with('gelombang')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('nomor', 'like', "%{$cari}%")
                        ->orWhere('nama_siswa', 'like', "%{$cari}%")
                        ->orWhere('nama_wali', 'like', "%{$cari}%")
                        ->orWhere('whatsapp', 'like', "%{$cari}%");
                });
            })
            ->orderByDesc('id')
            ->limit($cari !== '' ? 25 : 10)
            ->get();

        return [
            'status' => $status,
            'total' => $total,
            'hariIni' => Registration::query()->whereDate('created_at', today())->count(),
            'gelombang' => $gelombang,
            'hariTes' => $hariTes,
            'daftar' => $daftar,
            'cari' => $cari,
            'fitur' => $this->tautanFitur(),
        ];
    }

    /**
     * Pintasan seluruh fitur SPMB (dinamis dari resource/page yang ada).
     *
     * @return array<int, array{judul:string, ket:string, tautan:string, ikon:string}>
     */
    protected function tautanFitur(): array
    {
        // Tab status bawaan halaman Pendaftaran SPMB (bukan filter tabel).
        $urlStatus = fn (string $status) => RegistrationResource::getUrl('index', ['tab' => $status]);

        return [
            [
                'judul' => 'Pendaftaran SPMB',
                'ket' => 'Semua pendaftar, verifikasi, ubah status',
                'tautan' => RegistrationResource::getUrl(),
                'ikon' => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
            ],
            [
                'judul' => 'Belum terverifikasi',
                'ket' => 'Periksa bukti bayar lalu verifikasi',
                'tautan' => $urlStatus('baru'),
                'ikon' => 'M12 9v4m0 4h.01M10.3 3.9L2.4 18a1.7 1.7 0 001.5 2.5h16.2a1.7 1.7 0 001.5-2.5L13.7 3.9a1.7 1.7 0 00-3 0z',
            ],
            [
                'judul' => 'Gelombang & Jadwal',
                'ket' => 'Gelombang dan hari tes',
                'tautan' => \App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource::getUrl(),
                'ikon' => 'M8 2v4m8-4v4M3 10h18M5 6h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z',
            ],
            [
                'judul' => 'Paket Soal CBT',
                'ket' => 'Paket per mapel, jadwal, durasi',
                'tautan' => \App\Filament\Resources\SpmbPaketSoals\SpmbPaketSoalResource::getUrl(),
                'ikon' => 'M8 4h8a2 2 0 012 2v14l-6-3-6 3V6a2 2 0 012-2z',
            ],
            [
                'judul' => 'Bank Soal',
                'ket' => 'Kumpulan soal siap dipakai',
                'tautan' => \App\Filament\Resources\SpmbBankSoals\SpmbBankSoalResource::getUrl(),
                'ikon' => 'M4 5h16v14H4zM8 9h8M8 13h5',
            ],
            [
                'judul' => 'Hasil Tes CBT',
                'ket' => 'Skor, pelanggaran, reset ujian',
                'tautan' => \App\Filament\Resources\SpmbUjians\SpmbUjianResource::getUrl(),
                'ikon' => 'M4 19V9m5 10V5m5 14v-7m5 7V8',
            ],
            [
                'judul' => 'Rekap Hasil Tes',
                'ket' => 'Nilai CBT, BTQ, keputusan panitia',
                'tautan' => RekapNilaiSpmb::getUrl(),
                'ikon' => 'M4 6h16M4 12h10M4 18h7',
            ],
            [
                'judul' => 'Nilai BTQ',
                'ket' => 'Input nilai baca, tulis, sholat',
                'tautan' => \App\Filament\Resources\SpmbNilaiQurans\SpmbNilaiQuranResource::getUrl(),
                'ikon' => 'M12 6.5C10.5 4.9 8.4 4 6 4H4v14h2c2.4 0 4.5.9 6 2.5 1.5-1.6 3.6-2.5 6-2.5h2V4h-2c-2.4 0-4.5.9-6 2.5z',
            ],
            [
                'judul' => 'Wawancara',
                'ket' => 'Nilai wawancara minat & bakat',
                'tautan' => \App\Filament\Resources\SpmbWawancaras\SpmbWawancaraResource::getUrl(),
                'ikon' => 'M21 12a8 8 0 01-8 8H7l-4 3V12a8 8 0 018-8h2a8 8 0 018 8z',
            ],
            [
                'judul' => 'Pengaturan SPMB',
                'ket' => 'Tanggal pengumuman & KKM',
                'tautan' => PengaturanSpmb::getUrl(),
                'ikon' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.9l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-2.9 1.2V21a2 2 0 11-4 0v-.1A1.7 1.7 0 006 19.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1A1.7 1.7 0 003 13.6H3a2 2 0 110-4h.1A1.7 1.7 0 004.7 7.1L4.6 7a2 2 0 112.8-2.8l.1.1A1.7 1.7 0 0010.4 3V3a2 2 0 114 0v.1a1.7 1.7 0 002.9 1.2l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.9V11a2 2 0 110 4z',
            ],
        ];
    }
}
