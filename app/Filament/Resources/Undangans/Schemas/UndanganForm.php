<?php

namespace App\Filament\Resources\Undangans\Schemas;

use App\Models\Undangan;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class UndanganForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tamu yang diundang')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nama_tamu')
                            ->label('Nama tamu / undangan ditujukan kepada')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, Set $set) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            })
                            ->helperText('Contoh: Bapak Ahmad Fauzan / Ibu Siti Aminah'),

                        TextInput::make('keterangan')
                            ->label('Keterangan (opsional)')
                            ->maxLength(160)
                            ->helperText('Muncul kecil di bawah nama, mis. "Orang Tua/Wali dari Ahmad Fauzan"'),

                        Select::make('kategori')
                            ->label('Kategori tamu')
                            ->options(Undangan::KATEGORI)
                            ->default('orang_tua')
                            ->native(false)
                            ->helperText('Kategori Guru/Pegawai = tautan UMUM: dipakai banyak orang, pengisi wajib menulis nama + memilih unit (KB/TK/SD/SMP Arafah).'),

                        TextInput::make('wa')
                            ->label('Nomor WhatsApp (opsional)')
                            ->tel()
                            ->maxLength(25)
                            ->helperText('Bila diisi, tombol "Kirim WhatsApp" muncul di daftar tamu.'),

                        TextInput::make('jumlah_orang')
                            ->label('Perkiraan jumlah orang')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10)
                            ->default(2),

                        Toggle::make('aktif')
                            ->label('Tautan aktif (bisa dibuka tamu)')
                            ->default(true),
                    ]),

                Section::make('Tautan undangan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('slug')
                            ->label('Slug tautan')
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->helperText('Dipakai di akhir tautan. Biarkan otomatis dari nama; ubah hanya bila perlu.')
                            ->prefix(url('/undangan/gesenta:')),

                        Placeholder::make('tautan_siap')
                            ->label('Tautan siap dibagikan')
                            ->visibleOn('edit')
                            ->content(fn (?Undangan $record) => $record ? $record->tautan : '—'),
                    ]),

                Section::make('Konfirmasi kehadiran')
                    ->columns(2)
                    ->description('Terisi otomatis saat tamu mengonfirmasi lewat halaman undangan; panitia juga boleh mengubah manual.')
                    ->schema([
                        Select::make('status_hadir')
                            ->label('Status kehadiran')
                            ->options(Undangan::STATUS)
                            ->default('belum')
                            ->native(false),

                        TextInput::make('jumlah_hadir')
                            ->label('Jumlah hadir')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(10),

                        Textarea::make('pesan')
                            ->label('Ucapan / pesan tamu')
                            ->rows(3)
                            ->maxLength(300)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
