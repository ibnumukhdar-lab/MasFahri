<?php

namespace App\Support;

use App\Models\Registration;
use App\Models\SpmbFormulir;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Satu sumber aturan & langkah untuk FORMULIR PENDAFTARAN MURID BARU (26 kolom + pas foto),
 * dipakai dua pintu:
 *   1. pendaftar sendiri di Area Pendaftar (/spmb/dasbor), dan
 *   2. panitia di panel /kelola (wali murid yang gagap teknologi).
 *
 * Tujuannya: dua pintu itu tidak boleh berbeda hasil — validasi, pas foto, sinkron biodata,
 * dan perpindahan status ke Tahap tes semuanya lewat kelas ini.
 */
class FormulirSpmb
{
    /** Aturan dasar: semua boleh kosong (mode DRAF). */
    public const ATURAN = [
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

    /** Nama kolom yang enak dibaca pada pesan galat. */
    public const ATRIBUT = [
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
    ];

    public const PESAN = [
        'required' => ':attribute wajib diisi.',
        'digits' => ':attribute harus :digits angka.',
        'golongan_darah.in' => 'Pilih golongan darah yang tersedia.',
        'ayah_penghasilan.in' => 'Pilih rentang penghasilan ayah.',
        'ibu_penghasilan.in' => 'Pilih rentang penghasilan ibu.',
        'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
        'foto.image' => 'Pas foto harus berupa gambar (JPG/PNG/WEBP).',
        'foto.max' => 'Ukuran pas foto maksimal 4 MB.',
    ];

    /** Status yang boleh naik ke Tahap tes setelah formulir diserahkan. */
    public const STATUS_BOLEH_NAIK = ['baru', 'dihubungi', 'lengkapi_formulir'];

    /**
     * Aturan validasi. $wajibSemua = true dipakai tombol "Simpan & serahkan".
     *
     * @return array<string, array<int, string>>
     */
    public static function aturan(bool $wajibSemua = false): array
    {
        if (! $wajibSemua) {
            return self::ATURAN;
        }

        $aturan = self::ATURAN;

        foreach ($aturan as $kolom => $baris) {
            if ($kolom !== 'foto') {
                $aturan[$kolom][0] = 'required';
            }
        }

        return $aturan;
    }

    /** Simpan pas foto ke disk media (folder spmb-formulir) → path relatif. */
    public static function simpanFoto(Registration $registrasi, UploadedFile $berkas): string
    {
        $nama = $registrasi->nomor.'-'.Str::random(6).'.'
            .strtolower($berkas->getClientOriginalExtension() ?: 'jpg');

        return (string) Storage::disk('media')->putFileAs('spmb-formulir', $berkas, $nama);
    }

    /**
     * Selaraskan kolom yang tumpang-tindih ke spmb_biodata, supaya kartu tes,
     * halaman kelengkapan, dan dasbor membaca angka yang sama.
     *
     * @param  array<string, mixed>  $data
     */
    public static function sinkronBiodata(Registration $registrasi, array $data): void
    {
        $ambil = fn (string $kolom) => filled($data[$kolom] ?? null) ? $data[$kolom] : null;

        $alamat = trim(implode(', ', array_filter([
            $ambil('alamat_jalan'),
            $ambil('kelurahan') ? 'Kel. '.$ambil('kelurahan') : null,
            $ambil('kecamatan') ? 'Kec. '.$ambil('kecamatan') : null,
        ])));

        $registrasi->biodata()->updateOrCreate([], array_filter([
            'nik' => $ambil('nik'),
            'nisn' => $ambil('nisn'),
            'tempat_lahir' => $ambil('tempat_lahir'),
            'tanggal_lahir' => $ambil('tanggal_lahir'),
            'alamat' => $alamat !== '' ? $alamat : null,
            'anak_ke' => $ambil('anak_ke'),
            'jumlah_saudara' => $ambil('dari_bersaudara'),
            'nama_ayah' => $ambil('ayah_nama'),
            'pekerjaan_ayah' => $ambil('ayah_pekerjaan'),
            'nama_ibu' => $ambil('ibu_nama'),
            'pekerjaan_ibu' => $ambil('ibu_pekerjaan'),
        ], fn ($v) => $v !== null && $v !== ''));
    }

    /**
     * Tandai formulir DISERAHKAN: isi terkirim_pada, sinkron biodata, lalu bila
     * tahapnya masih di bawah tes → pindah ke Tahap tes + terbitkan kode tes.
     *
     * @param  array<string, mixed>  $data
     * @return bool  true = status ikut naik ke Tahap tes
     */
    public static function serahkan(Registration $registrasi, SpmbFormulir $formulir, array $data): bool
    {
        $formulir->fill($data);
        $formulir->terkirim_pada = now();
        $formulir->save();

        self::sinkronBiodata($registrasi, $data);

        if (! in_array($registrasi->status, self::STATUS_BOLEH_NAIK, true)) {
            return false;
        }

        $registrasi->update(['status' => 'tes']);
        $registrasi->pastikanKodeTes();

        return true;
    }

    /** Formulir sudah diserahkan (final) atau masih draf? */
    public static function sudahDiserahkan(?SpmbFormulir $formulir): bool
    {
        return (bool) $formulir?->terkirim_pada;
    }
}
