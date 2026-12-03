<?php

namespace App\Filament\Resources\Registrations\Schemas;

use App\Models\Registration;
use App\Models\SpmbGelombang;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Form pendaftaran SPMB tidak dibuka untuk pendaftar baru di panel (pendaftar
 * mengisi lewat situs publik). Form ini dipakai panitia untuk MEMBANTU
 * membetulkan data pendaftar yang salah/typo, plus aksi "Ubah status & pesan".
 */
class RegistrationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data pendaftar')
                    ->description('Boleh dirapikan panitia bila pendaftar salah isi atau tidak paham cara mengubahnya.')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('nomor')
                            ->label('Nomor pendaftaran')
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('kode_tes')
                            ->label('Kode tes CBT')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('terbit saat masuk tahap tes'),

                        TextInput::make('nama_siswa')
                            ->label('Nama lengkap siswa')
                            ->required()
                            ->maxLength(150),

                        Select::make('jenis_kelamin')
                            ->label('Jenis kelamin')
                            ->options(['Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan'])
                            ->native(false),

                        TextInput::make('sekolah_asal')
                            ->label('Sekolah asal')
                            ->maxLength(150),

                        TextInput::make('kota_asal')
                            ->label('Kota asal')
                            ->maxLength(100)
                            ->placeholder('mis. Sampit')
                            ->helperText('Tampil di kartu wali (kartu wawancara orang tua).'),

                        Select::make('minat_program')
                            ->label('Jalur pendaftaran')
                            ->options(fn (): array => self::pilihanJalur())
                            ->native(false),

                        Select::make('tahun_ajaran')
                            ->label('Tahun ajaran')
                            ->options(fn (): array => self::pilihanTahunAjaran())
                            ->native(false),

                        Select::make('gelombang_id')
                            ->label('Gelombang')
                            ->relationship('gelombang', 'nama')
                            ->placeholder('— belum ditentukan —')
                            ->native(false),

                        TextInput::make('nama_wali')
                            ->label('Nama orang tua / wali')
                            ->required()
                            ->maxLength(150),

                        TextInput::make('whatsapp')
                            ->label('Nomor WhatsApp')
                            ->tel()
                            ->required()
                            ->maxLength(25)
                            ->helperText('Dipakai juga sebagai kata sandi Area Pendaftar.'),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(150),

                        Textarea::make('catatan')
                            ->label('Catatan pendaftar')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),

                Section::make('Tindak lanjut')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(Registration::STATUS)
                            ->required()
                            ->native(false),

                        Textarea::make('pesan_admin')
                            ->label('Pesan untuk pendaftar')
                            ->rows(4)
                            ->maxLength(1000)
                            ->helperText('Tampil di halaman cek status SPMB.'),
                    ]),
            ]);
    }

    /** Skema khusus aksi ubah status. */
    public static function statusSchema(): array
    {
        return [
            Select::make('status')
                ->label('Status')
                ->options(Registration::STATUS)
                ->required()
                ->native(false),

            Textarea::make('pesan_admin')
                ->label('Pesan untuk pendaftar')
                ->rows(4)
                ->maxLength(1000),
        ];
    }

    /**
     * Pilihan jalur = nilai yang sudah ada di data + 3 jalur resmi.
     *
     * @return array<string, string>
     */
    protected static function pilihanJalur(): array
    {
        $dariData = Registration::query()
            ->whereNotNull('minat_program')
            ->distinct()
            ->orderBy('minat_program')
            ->pluck('minat_program')
            ->filter()
            ->all();

        $pilihan = array_unique(array_merge(
            ['Jalur Reguler', 'Jalur Prestasi', 'Jalur Penghafal Al-Quran'],
            $dariData,
        ));

        $hasil = [];
        foreach ($pilihan as $jalur) {
            $hasil[$jalur] = $jalur;
        }

        return $hasil;
    }

    /**
     * Pilihan tahun ajaran = data yang ada + tahun berjalan & berikutnya.
     *
     * @return array<string, string>
     */
    protected static function pilihanTahunAjaran(): array
    {
        $dariData = Registration::query()
            ->whereNotNull('tahun_ajaran')
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->pluck('tahun_ajaran')
            ->all();

        $pilihan = array_unique(array_merge(['2027/2028', '2028/2029'], $dariData));
        sort($pilihan);

        $hasil = [];
        foreach ($pilihan as $tahun) {
            $hasil[$tahun] = $tahun;
        }

        return $hasil;
    }

    /** Daftar gelombang untuk pilihan manual (bila tak mau pakai relationship). */
    public static function pilihanGelombang(): array
    {
        return SpmbGelombang::query()
            ->orderByDesc('mulai')
            ->get()
            ->mapWithKeys(fn (SpmbGelombang $g): array => [$g->id => $g->nama.' · '.$g->tahun_ajaran])
            ->all();
    }
}
