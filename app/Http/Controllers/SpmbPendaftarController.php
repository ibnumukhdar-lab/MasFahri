<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\SpmbBiodata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Area pendaftar SPMB: login dengan nomor pendaftaran + sandi nomor WhatsApp.
 * Dashboard baru terbuka setelah panitia menandai status selain 'baru'
 * (aksi "Tandai dihubungi"/"Terima"/"Ubah status" di panel).
 */
class SpmbPendaftarController extends Controller
{
    /** Status yang dianggap "sudah diverifikasi panitia". */
    public const STATUS_TERVERIFIKASI = ['dihubungi', 'lengkapi_formulir', 'tes', 'diterima'];

    public function formLogin()
    {
        return view('spmb-masuk');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:40'],
            'whatsapp' => ['required', 'string', 'max:25'],
        ], [
            'nomor.required' => 'Nomor pendaftaran wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $nomor = strtoupper(trim($data['nomor']));
        $wa = preg_replace('/\D+/', '', $data['whatsapp']);

        $registrasi = Registration::where('nomor', $nomor)->first();

        if (! $registrasi || $this->sandiTidakCocok($registrasi, $wa)) {
            return back()->withErrors(['nomor' => 'Nomor pendaftaran atau nomor WhatsApp tidak cocok.'])->onlyInput('nomor');
        }

        // Simpan sesi pendaftar (bukan akun User — id saja).
        $request->session()->put('spmb_pendaftar_id', $registrasi->id);
        $request->session()->regenerate();

        if (! $this->terverifikasi($registrasi)) {
            return redirect()->route('spmb.pendaftar.kena')->with('nomor', $registrasi->nomor);
        }

        // Bila formulir belum diserahkan, langsung antar ke bagian formulir (bukan beranda dasbor).
        $formulir = $registrasi->formulir()->first();
        $perluFormulir = in_array($registrasi->status, ['dihubungi', 'lengkapi_formulir'], true)
            && ! $formulir?->terkirim_pada;

        return redirect()->to(route('spmb.pendaftar.dasbor') . ($perluFormulir ? '#formulir' : ''));
    }

    public function logout(Request $request)
    {
        $request->session()->forget('spmb_pendaftar_id');
        $request->session()->regenerateToken();

        return redirect()->route('spmb.pendaftar.masuk');
    }

    /** Halaman keterangan "belum terverifikasi". */
    public function belumVerifikasi(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }

        return view('spmb-kena', ['registrasi' => $registrasi]);
    }

    public function dasbor(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }
        if (! $this->terverifikasi($registrasi)) {
            return redirect()->route('spmb.pendaftar.kena');
        }

        if ($registrasi->status === 'tes') {
            $registrasi->pastikanKodeTes();
        }
        $registrasi->load('ujian');

        $quran = $registrasi->nilaiQuran()->first();
        $wawancara = $registrasi->wawancara()->first();

        $paketWajib = \App\Models\SpmbPaketSoal::query()
            ->where('aktif', true)->where('wajib', true)->orderBy('urutan')->get();
        $tanggalTes = $paketWajib->pluck('tanggal_tes')->filter()->sort()->last();

        $manual = \App\Models\Setting::ambil('spmb_tanggal_pengumuman');
        $tanggalPengumuman = $manual
            ? \Carbon\Carbon::parse($manual)
            : ($tanggalTes ? $tanggalTes->copy()->addDay() : null);

        return view('spmb-dasbor', [
            'registrasi' => $registrasi,
            'biodata' => $registrasi->biodata()->firstOrCreate([]),
            'formulir' => $registrasi->formulir()->firstOrCreate([]),
            'ujian' => $registrasi->ujianSemua()->latest('id')->first(),
            'progresTes' => $registrasi->progresTes(),
            'quran' => $quran,
            'wawancara' => $wawancara,
            'tanggalTes' => $tanggalTes,
            'tanggalPengumuman' => $tanggalPengumuman,
        ]);
    }

    /** Bukti kelulusan (cetak) — hanya untuk pendaftar yang dinyatakan diterima. */
    public function bukti(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }
        if ($registrasi->status !== 'diterima') {
            return redirect()->route('spmb.pendaftar.dasbor')
                ->withErrors(['bukti' => 'Bukti kelulusan hanya tersedia bagi pendaftar yang dinyatakan diterima.']);
        }

        $quran = $registrasi->nilaiQuran()->first();
        $wawancara = $registrasi->wawancara()->first();
        $progres = $registrasi->progresTes();

        $nilai = [
            'tpa' => $progres['rata'] ?? null,
            'btq' => $quran?->skor_btq,
            'wawancara' => $wawancara?->skor_wawancara,
        ];
        $isi = array_filter($nilai, fn ($v) => $v !== null);
        $nilaiAkhir = $isi ? (int) round(array_sum($isi) / count($isi)) : null;

        $paketWajib = \App\Models\SpmbPaketSoal::query()
            ->where('aktif', true)->where('wajib', true)->get();
        $tanggalTes = $paketWajib->pluck('tanggal_tes')->filter()->sort()->last();

        $manual = \App\Models\Setting::ambil('spmb_tanggal_pengumuman');
        $tanggalPengumuman = $manual
            ? \Carbon\Carbon::parse($manual)
            : ($tanggalTes ? $tanggalTes->copy()->addDay() : null);

        return view('spmb-bukti', [
            'registrasi' => $registrasi,
            'formulir' => $registrasi->formulir()->first(),
            'nilai' => $nilai,
            'nilaiAkhir' => $nilaiAkhir,
            'tanggalPengumuman' => $tanggalPengumuman,
            'kodeVerifikasi' => strtoupper(substr(md5($registrasi->nomor.'|'.$registrasi->kode_tes), 0, 10)),
        ]);
    }

    public function simpanBiodata(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }
        if (! $this->terverifikasi($registrasi)) {
            return redirect()->route('spmb.pendaftar.kena');
        }
        $data = $request->validate([
            'nik' => ['nullable', 'digits:16'],
            'nisn' => ['nullable', 'digits_between:8,12'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:600'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:20'],
            'jumlah_saudara' => ['nullable', 'integer', 'min:0', 'max:30'],
            'nama_ayah' => ['nullable', 'string', 'max:120'],
            'pekerjaan_ayah' => ['nullable', 'string', 'max:120'],
            'nama_ibu' => ['nullable', 'string', 'max:120'],
            'pekerjaan_ibu' => ['nullable', 'string', 'max:120'],
            'telepon_rumah' => ['nullable', 'string', 'max:25'],
            'hobi' => ['nullable', 'string', 'max:150'],
            'foto' => ['nullable', 'image', 'max:4096'],
        ], [
            'nik.digits' => 'NIK harus 16 angka.',
            'nisn.digits_between' => 'NISN 8-12 angka.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'foto.image' => 'Foto harus berupa gambar (JPG/PNG).',
            'foto.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        if ($request->hasFile('foto')) {
            $berkas = $request->file('foto');
            $nama = 'spmb-biodata/' . $registrasi->nomor . '-' . \Illuminate\Support\Str::random(6) . '.'
                . strtolower($berkas->getClientOriginalExtension() ?: 'jpg');
            Storage::disk('media')->put($nama, file_get_contents($berkas->getRealPath()));
            $data['foto'] = $nama;
        } else {
            unset($data['foto']);
        }

        $registrasi->biodata()->updateOrCreate([], $data);

        return back()->with('sukses', 'Biodata tersimpan. Terima kasih!');
    }

    /**
     * Simpan Formulir Pendaftaran Murid Baru (Data Pribadi + Data Orang Tua/Wali
     * + pas foto latar merah). Dipakai saat status "Lengkapi formulir".
     * Bila formulir lengkap tersimpan, status otomatis pindah ke Tahap tes.
     */
    public function simpanFormulir(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }
        if (! $this->terverifikasi($registrasi)) {
            return redirect()->route('spmb.pendaftar.kena');
        }

        // Dua mode: "simpan" = draf (boleh sebagian, mis. foto belum siap),
        // "serahkan" = formulir wajib lengkap semua + pas foto → final.
        $serahkan = $request->input('aksi') === 'serahkan';

        $aturan = [
            'nama_panggilan' => ['nullable', 'string', 'max:100'],
            'nisn' => ['nullable', 'digits:10'],
            'nik' => ['nullable', 'digits:16'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'golongan_darah' => ['nullable', 'in:A,B,AB,O,-'],
            'suku_bangsa' => ['nullable', 'string', 'max:80'],
            'anak_ke' => ['nullable', 'integer', 'min:1', 'max:20'],
            'dari_bersaudara' => ['nullable', 'integer', 'min:1', 'max:30'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'alamat_ortu' => ['nullable', 'string', 'max:500'],
            'ayah_nama' => ['nullable', 'string', 'max:120'],
            'ayah_ttl' => ['nullable', 'string', 'max:150'],
            'ayah_pendidikan' => ['nullable', 'string', 'max:60'],
            'ayah_pekerjaan' => ['nullable', 'string', 'max:120'],
            'ayah_penghasilan' => ['nullable', 'in:<2jt,2-5jt,>5jt'],
            'ayah_telepon' => ['nullable', 'string', 'max:25'],
            'ibu_nama' => ['nullable', 'string', 'max:120'],
            'ibu_ttl' => ['nullable', 'string', 'max:150'],
            'ibu_pendidikan' => ['nullable', 'string', 'max:60'],
            'ibu_pekerjaan' => ['nullable', 'string', 'max:120'],
            'ibu_penghasilan' => ['nullable', 'in:<2jt,2-5jt,>5jt'],
            'ibu_telepon' => ['nullable', 'string', 'max:25'],
            'foto' => ['nullable', 'image', 'max:4096'],
        ];

        if ($serahkan) {
            foreach ($aturan as $kolom => $r) {
                if ($kolom !== 'foto') {
                    $aturan[$kolom][0] = 'required';
                }
            }
        }

        $data = $request->validate($aturan, [
            'required' => ':attribute wajib diisi.',
            'nisn.digits' => 'NISN harus 10 angka.',
            'nik.digits' => 'NIK harus 16 angka.',
            'golongan_darah.in' => 'Pilih golongan darah yang tersedia.',
            'penghasilan.in' => 'Pilih rentang penghasilan.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'foto.image' => 'Pas foto harus berupa gambar (JPG/PNG/WEBP).',
            'foto.max' => 'Ukuran pas foto maksimal 4 MB.',
        ], [
            'nama_panggilan' => 'Nama panggilan',
            'nisn' => 'NISN',
            'nik' => 'NIK',
            'tempat_lahir' => 'Tempat lahir',
            'tanggal_lahir' => 'Tanggal lahir',
            'golongan_darah' => 'Golongan darah',
            'suku_bangsa' => 'Suku bangsa',
            'anak_ke' => 'Anak ke-',
            'dari_bersaudara' => 'Jumlah bersaudara',
            'alamat_jalan' => 'Alamat jalan',
            'kelurahan' => 'Kelurahan/desa',
            'kecamatan' => 'Kecamatan',
            'alamat_ortu' => 'Alamat tinggal orang tua/wali',
            'ayah_nama' => 'Nama ayah',
            'ayah_ttl' => 'Tempat tanggal lahir ayah',
            'ayah_pendidikan' => 'Pendidikan ayah',
            'ayah_pekerjaan' => 'Pekerjaan ayah',
            'ayah_penghasilan' => 'Penghasilan ayah',
            'ayah_telepon' => 'Telepon ayah',
            'ibu_nama' => 'Nama ibu',
            'ibu_ttl' => 'Tempat tanggal lahir ibu',
            'ibu_pendidikan' => 'Pendidikan ibu',
            'ibu_pekerjaan' => 'Pekerjaan ibu',
            'ibu_penghasilan' => 'Penghasilan ibu',
            'ibu_telepon' => 'Telepon ibu',
        ]);

        $formulir = $registrasi->formulir()->firstOrCreate([]);

        if ($request->hasFile('foto')) {
            $berkas = $request->file('foto');
            $nama = 'spmb-formulir/' . $registrasi->nomor . '-' . \Illuminate\Support\Str::random(6) . '.'
                . strtolower($berkas->getClientOriginalExtension() ?: 'jpg');
            Storage::disk('media')->put($nama, file_get_contents($berkas->getRealPath()));
            $data['foto_latar_merah'] = $nama;
        }
        unset($data['foto']);

        // Mode draf: boleh belum lengkap & belum ada foto — bisa dilanjutkan nanti.
        if (! $serahkan) {
            $data['disimpan_pada'] = now();
            $formulir->update($data);

            return back()->with('sukses', 'Draf formulir tersimpan. Lengkapi sisa data dan unggah pas foto latar merah bila sudah siap, lalu tekan "Simpan & Serahkan".');
        }

        // Mode serahkan: wajib lengkap semua + pas foto latar merah.
        if (! ($data['foto_latar_merah'] ?? $formulir->foto_latar_merah)) {
            return back()->withErrors(['foto' => 'Pas foto latar merah wajib diunggah sebelum formulir diserahkan.'])->withInput();
        }

        $data['terkirim_pada'] = now();
        $formulir->update($data);

        // Selaraskan field yang tumpang-tindih ke biodata (kartu tes & kelengkapan ikut terisi).
        $registrasi->biodata()->updateOrCreate([], array_filter([
            'nik' => $data['nik'],
            'nisn' => $data['nisn'],
            'tempat_lahir' => $data['tempat_lahir'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'alamat' => trim($data['alamat_jalan'] . ', Kel. ' . $data['kelurahan'] . ', Kec. ' . $data['kecamatan']),
            'anak_ke' => $data['anak_ke'],
            'jumlah_saudara' => $data['dari_bersaudara'],
            'nama_ayah' => $data['ayah_nama'],
            'pekerjaan_ayah' => $data['ayah_pekerjaan'],
            'nama_ibu' => $data['ibu_nama'],
            'pekerjaan_ibu' => $data['ibu_pekerjaan'],
        ], fn ($v) => $v !== null && $v !== ''));

        // Formulir lengkap → otomatis pindah ke tahap tes + kode tes terbit.
        if (in_array($registrasi->status, ['dihubungi', 'lengkapi_formulir'], true)) {
            $registrasi->update(['status' => 'tes']);
            $registrasi->pastikanKodeTes();
        }

        return back()->with('sukses', 'Formulir diserahkan — Anda otomatis masuk Tahap tes. Kartu tes & kode CBT sudah bisa dibuka di halaman ini.');
    }

    // ---------- kartu tes & CBT ----------

    /** Kartu tes (halaman cetak) — kode tes jadi gerbang masuk CBT. */
    public function kartu(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }
        if ($registrasi->status !== 'tes' && ! $registrasi->ujian()->exists()) {
            return redirect()->route('spmb.pendaftar.dasbor');
        }

        $kode = $registrasi->pastikanKodeTes();

        return view('spmb-kartu', [
            'registrasi' => $registrasi,
            'kode' => $kode,
            'jadwal' => $registrasi->gelombang?->jadwalTes()->where('aktif', true)->get() ?? collect(),
            'jadwalHari' => $registrasi->gelombang?->jadwalPerHari() ?? collect(),
            'paketList' => \App\Models\SpmbPaketSoal::query()
                ->where('aktif', true)->where('wajib', true)
                ->orderBy('urutan')->orderBy('id')->get(),
            'paket' => \App\Models\SpmbPaketSoal::untukPendaftar($registrasi)->first(fn ($p) => $p->dalamJadwal()),
        ]);
    }

    /**
     * Pintu masuk CBT. Satu hari bisa beberapa paket (per mata pelajaran);
     * siswa melihat SEMUA paket wajib + progres, dan harus menuntaskan semuanya.
     */
    public function tes(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }

        // Paket mengikuti GELOMBANG pendaftar (tautan ke jadwal tes gelombangnya).
        $paketWajib = \App\Models\SpmbPaketSoal::untukPendaftar($registrasi);

        $ujian = $registrasi->ujianSemua()->get()->keyBy('paket_id');

        // Hari tes terpaku pada TANGGAL (akses dibuka sejak awal hari), dan
        // pendaftar yang diputuskan ikut tes berikutnya boleh mengerjakan pada
        // tanggal jadwal susulannya.
        $susulanHariIni = $registrasi->susulanHariIni();

        $semua = $paketWajib->map(function ($p) use ($ujian, $susulanHariIni) {
            $u = $ujian[$p->id] ?? null;

            return [
                'paket' => $p,
                'ujian' => $u,
                'terbuka' => $p->dalamJadwal() || $susulanHariIni,
                'selesai' => $u !== null && $u->status === 'selesai',
                'sedang' => $u !== null && $u->status === 'sedang',
            ];
        });

        // Hanya paket yang SUDAH waktunya (atau yang sudah/pernah dikerjakan) yang
        // ditampilkan — paket yang jadwalnya belum tiba tidak muncul sama sekali.
        $daftar = $semua
            ->filter(fn (array $d): bool => $d['terbuka'] || $d['ujian'] !== null)
            ->values();

        $jumlah = $semua->count();
        $selesai = $semua->where('selesai', true)->count();
        $skor = $semua->where('selesai', true)->map(fn ($d) => (int) $d['ujian']->skor)->values();

        // Gelombang efektif (data lama bisa kosong → pakai gelombang berjalan).
        $gelombangTes = \App\Models\SpmbPaketSoal::gelombangPendaftar($registrasi);

        // Info jadwal: kapan tes akademik dibuka (untuk keadaan "belum waktunya").
        $jadwalAkademik = \App\Models\SpmbPaketSoal::jadwalAkademik($registrasi);
        $akademikBerikut = $jadwalAkademik->first(fn ($j) => $j->tanggal && $j->tanggal->toDateString() >= now()->toDateString())
            ?? $jadwalAkademik->last();

        // Label hari tes: pakai tanggal_tes, bila kosong ambil tanggal mulai jadwal.
        $tanggal = $paketWajib
            ->map(fn ($p) => ($p->tanggal_tes ?? $p->mulai_pada ?? $p->jadwalTes?->tanggal)?->translatedFormat('l, j F Y'))
            ->filter()->unique()->values();

        if ($tanggal->isEmpty() && $jadwalAkademik->isNotEmpty()) {
            $tanggal = $jadwalAkademik->map(fn ($j) => $j->tanggal?->translatedFormat('l, j F Y'))->filter()->unique()->values();
        }

        $hariTes = match (true) {
            $tanggal->count() === 1 => $tanggal->first(),
            $tanggal->count() > 1 => $tanggal->first().' – '.$tanggal->last(),
            default => null,
        };

        $btq = $registrasi->nilaiQuran()->first();

        return view('spmb-tes', [
            'registrasi' => $registrasi,
            'daftar' => $daftar,
            'jumlahPaket' => $jumlah,
            'selesaiPaket' => $selesai,
            'tuntas' => $jumlah > 0 && $selesai === $jumlah,
            'rataRata' => $skor->count() ? (int) round($skor->avg()) : null,
            'adaPaketAktif' => $semua->contains('terbuka', true),
            'adaPaketTerdaftar' => $jumlah > 0,
            'hariTes' => $hariTes,
            'akademikBerikut' => $akademikBerikut,
            'gelombangTes' => $gelombangTes,
            'hariIniHariTes' => $registrasi->hariIniHariTes(),
            'susulanHariIni' => $susulanHariIni,
            'terlewat' => $registrasi->terlewatHariTes(),
            'jadwalIkut' => $registrasi->jadwalIkut(),
            'jadwalBerikut' => $registrasi->jadwalTesBerikut(),
            'jadwalHariIni' => $gelombangTes?->jadwalPerHari() ?? collect(),
            'btqDinilai' => $btq && $btq->lengkap,
        ]);
    }

    /** Cocokkan kode tes → buat/lanjutkan percobaan untuk PAKET yang dipilih. */
    public function tesMulai(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }

        $data = $request->validate(
            [
                'kode' => ['required', 'string', 'max:12'],
                'paket_id' => ['required', 'integer'],
            ],
            [
                'kode.required' => 'Kode tes wajib diisi — lihat kartu tes Anda.',
                'paket_id.required' => 'Pilih paket tes yang ingin dikerjakan.',
            ]
        );

        $paket = \App\Models\SpmbPaketSoal::query()
            ->where('aktif', true)
            ->whereKey($data['paket_id'])
            ->first();

        if (! $paket) {
            return back()->withErrors(['kode' => 'Paket tes tidak ditemukan atau sudah ditutup panitia.']);
        }
        $susulan = $registrasi->susulanHariIni();

        if (! $paket->dalamJadwal() && ! $susulan) {
            return back()->withErrors(['kode' => 'Paket "'.$paket->judul.'" hanya bisa dikerjakan pada hari tesnya ('.$paket->jadwal.').']);
        }
        // Paket harus milik jadwal GELOMBANG pendaftar ini (bukan gelombang lain).
        if (! \App\Models\SpmbPaketSoal::untukPendaftar($registrasi)->contains('id', $paket->id)) {
            return back()->withErrors(['kode' => 'Paket "'.$paket->judul.'" bukan bagian jadwal tes gelombang Anda.']);
        }
        if ($paket->soal()->count() === 0) {
            return back()->withErrors(['kode' => 'Soal paket "'.$paket->judul.'" belum disiapkan panitia.']);
        }
        if ($registrasi->status !== 'tes' && ! $registrasi->ujian()->exists()) {
            return back()->withErrors(['kode' => 'Akun Anda belum masuk tahap tes. Hubungi panitia.']);
        }
        if (strtoupper(trim($data['kode'])) !== strtoupper((string) $registrasi->kode_tes)) {
            return back()->withErrors(['kode' => 'Kode tes tidak cocok. Periksa kembali kartu tes Anda.']);
        }

        $ujian = \App\Models\SpmbUjian::firstOrCreate(
            ['registration_id' => $registrasi->id, 'paket_id' => $paket->id],
            ['status' => 'sedang', 'mulai_pada' => now()]
        );

        if ($ujian->status === 'selesai') {
            return redirect()->route('spmb.pendaftar.tes')
                ->withErrors(['kode' => 'Paket "'.$paket->judul.'" sudah Anda selesaikan.']);
        }

        if ($ujian->sisa_detik <= 0) {
            $this->akhiriDanNilai($ujian);

            return redirect()->route('spmb.pendaftar.tes')
                ->withErrors(['kode' => 'Waktu tes paket "'.$paket->judul.'" sudah habis.']);
        }

        return redirect()->route('spmb.pendaftar.kerjakan', ['paket' => $paket->id]);
    }

    /** Halaman pengerjaan CBT (penuh layar). */
    public function kerjakan(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return redirect()->route('spmb.pendaftar.masuk');
        }

        $paketId = (int) $request->query('paket');

        $ujian = $registrasi->ujian()->with('paket.soal')
            ->when($paketId > 0, fn ($q) => $q->where('paket_id', $paketId))
            ->where('status', 'sedang')
            ->first();

        // Tautan lama tanpa ?paket → lanjutkan paket yang sedang berjalan.
        if (! $ujian) {
            $ujian = $registrasi->ujian()->with('paket.soal')->where('status', 'sedang')->first();
        }

        if (! $ujian) {
            return redirect()->route('spmb.pendaftar.tes');
        }

        if ($ujian->sisa_detik <= 0) {
            $this->akhiriDanNilai($ujian);

            return redirect()->route('spmb.pendaftar.tes');
        }

        // Kunci jawaban TIDAK pernah dikirim ke browser.
        $soal = $ujian->paket->soal->values()->map(fn ($s) => [
            'id' => $s->id,
            'teks' => $s->teks,
            'pilihan' => $s->pilihan,
        ]);

        // Sisa paket wajib setelah paket yang sedang dikerjakan ini (untuk arahan setelah submit).
        $wajib = \App\Models\SpmbPaketSoal::query()
            ->where('aktif', true)->where('wajib', true)
            ->orderBy('urutan')->orderBy('id')->get();

        $selesaiIds = $registrasi->ujianSemua()->where('status', 'selesai')->pluck('paket_id')->all();

        $sisaPaket = $wajib
            ->filter(fn ($p) => ! in_array($p->id, $selesaiIds, true) && $p->id !== $ujian->paket_id)
            ->values();

        return view('spmb-cbt', [
            'registrasi' => $registrasi,
            'paket' => $ujian->paket,
            'ujian' => $ujian,
            'sisaDetik' => $ujian->sisa_detik,
            'soal' => $soal,
            'sisaPaket' => $sisaPaket,
            'jumlahWajib' => $wajib->count(),
            'jumlahSelesai' => count(array_intersect($wajib->pluck('id')->all(), $selesaiIds)),
        ]);
    }

    /** Terima jawaban dari browser → nilai di server, simpan hasil. */
    public function simpanTes(Request $request)
    {
        $registrasi = $this->pendaftarSesi($request);
        if (! $registrasi) {
            return response()->json(['galat' => 'Sesi berakhir.'], 401);
        }

        $paketId = (int) ($request->input('paket_id') ?: $request->query('paket'));

        // Cari percobaan paket yang dimaksud (tanpa saringan status, supaya kiriman
        // ganda tetap dibalas skor — bukan "tidak ditemukan").
        $ujian = $registrasi->ujian()->with('paket.soal')
            ->when($paketId > 0, fn ($q) => $q->where('paket_id', $paketId))
            ->latest('id')
            ->first();

        if (! $ujian) {
            $ujian = $registrasi->ujian()->with('paket.soal')->latest('id')->first();
        }

        if (! $ujian) {
            return response()->json(['galat' => 'Ujian tidak ditemukan.'], 404);
        }
        if ($ujian->status === 'selesai') {
            return response()->json([
                'galat' => 'Ujian sudah selesai. Nilai direkap oleh panitia.',
            ], 409);
        }

        $jawaban = $request->input('jawaban', []);
        if (! is_array($jawaban)) {
            $jawaban = [];
        }

        $ujian->pelanggaran = max((int) $ujian->pelanggaran, (int) $request->input('pelanggaran', 0));
        $this->akhiriDanNilai($ujian, $jawaban);

        return response()->json([
            'status' => 'selesai',
            'pesan' => 'Jawaban diterima. Nilai direkap oleh panitia.',
            'pelanggaran' => $ujian->pelanggaran,
        ]);
    }

    /** Nilai di server: bandingkan kunci, tandai selesai, catat lewat waktu. */
    private function akhiriDanNilai(\App\Models\SpmbUjian $ujian, array $jawaban = []): void
    {
        $soal = $ujian->paket->soal;
        $benar = 0;

        foreach ($soal as $s) {
            $dipilih = strtoupper(trim((string) ($jawaban[$s->id] ?? '')));
            if ($dipilih !== '' && $dipilih === strtoupper((string) $s->kunci)) {
                $benar++;
            }
        }

        $total = $soal->count();
        $lewat = now()->gt($ujian->mulai_pada->copy()->addMinutes((int) $ujian->paket->durasi_menit)->addMinutes(2));

        $ujian->forceFill([
            'status' => 'selesai',
            'jawaban' => array_map(fn ($v) => (string) $v, $jawaban ?: (array) $ujian->jawaban),
            'benar' => $benar,
            'total' => $total,
            'skor' => $total > 0 ? (int) round($benar / $total * 100) : 0,
            'selesai_pada' => now(),
            'pelanggaran' => (int) $ujian->pelanggaran + ($lewat ? 1 : 0),
        ])->save();
    }

    // ---------- pembantu ----------

    private function pendaftarSesi(Request $request): ?Registration
    {
        $id = $request->session()->get('spmb_pendaftar_id');

        return $id ? Registration::find($id) : null;
    }

    private function terverifikasi(Registration $r): bool
    {
        return in_array($r->status, self::STATUS_TERVERIFIKASI, true);
    }

    /** Sandi = nomor WA yang didaftarkan; cocok dengan atau tanpa awalan 62/0. */
    private function sandiTidakCocok(Registration $r, string $wa): bool
    {
        $tersimpan = preg_replace('/\D+/', '', (string) $r->whatsapp);

        // 08xx vs 628xx dianggap sama.
        $normal = fn (string $n): string => str_starts_with($n, '62') ? '0' . substr($n, 2) : $n;

        return $wa === '' || $normal($wa) !== $normal($tersimpan);
    }
}
