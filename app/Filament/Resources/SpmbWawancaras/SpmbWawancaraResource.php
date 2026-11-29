<?php

namespace App\Filament\Resources\SpmbWawancaras;

use App\Filament\Resources\SpmbWawancaras\Pages;
use App\Models\Registration;
use App\Models\SpmbWawancara;
use App\Support\KartuPeserta;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Wawancara minat & bakat — diisi penguji/panitia.
 *
 * Alur sama dengan Nilai BTQ: masukkan nomor pendaftaran lebih dulu
 * (SPMB-2027-0001), lalu sistem membuka halaman penilaian siswa tersebut.
 */
class SpmbWawancaraResource extends Resource
{
    protected static ?string $model = SpmbWawancara::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $slug = 'wawancara';

    protected static ?string $navigationLabel = 'Wawancara Minat & Bakat';

    protected static ?string $modelLabel = 'nilai wawancara';

    protected static ?string $pluralModelLabel = 'Wawancara Minat & Bakat';

    protected static string | UnitEnum | null $navigationGroup = 'Penerimaan SPMB';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Text::make('gaya_wawancara')->content(KartuPeserta::css()),

            Text::make('kartu_peserta')
                ->content(fn (?SpmbWawancara $record): HtmlString => $record?->registration
                    ? KartuPeserta::kartu(
                        (string) $record->registration->nomor,
                        (string) $record->registration->nama_siswa,
                        [
                            'Minat' => $record->nilai_minat,
                            'Bakat' => $record->nilai_bakat,
                            'Komunikasi' => $record->nilai_komunikasi,
                        ],
                        $record->skor_wawancara,
                        'Nilai wawancara',
                        $record->registration->tahun_ajaran.' · '.($record->registration->minat_program ?: 'Reguler')
                            .($record->penilai ? ' · Penguji: '.$record->penilai : '')
                    )
                    : new HtmlString(''))
                ->visibleOn('edit'),

            // Langkah pertama saat membuat: nomor pendaftaran peserta.
            TextInput::make('nomor_cari')
                ->label('Nomor registrasi pendaftaran')
                ->placeholder('SPMB-2027-0001')
                ->required()
                ->autofocus()
                ->autocomplete(false)
                ->live(onBlur: true)
                ->extraInputAttributes(['style' => KartuPeserta::inputNomor(), 'inputmode' => 'text'])
                ->helperText(function (?string $state): string {
                    $cari = Registration::cariNomor($state);

                    if (! $cari) {
                        return filled($state)
                            ? 'Nomor tidak ditemukan. Periksa lagi (contoh: SPMB-2027-0001).'
                            : 'Contoh: SPMB-2027-0001 · bisa juga ketik 2027-0001.';
                    }

                    $sudah = SpmbWawancara::where('registration_id', $cari->id)->exists();

                    return 'Siswa: '.$cari->nama_siswa.' · '.$cari->tahun_ajaran
                        .($sudah ? ' · nilai wawancara sudah ada, akan dibuka untuk diubah' : ' · belum diwawancarai');
                })
                ->visibleOn('create')
                ->columnSpanFull(),

            Section::make('Nilai aspek wawancara')
                ->description('Isi 0–100 untuk tiap aspek.')
                ->schema([
                    TextInput::make('nilai_minat')->label('Minat')
                        ->numeric()->minValue(0)->maxValue(100)->inputMode('numeric')
                        ->extraAttributes(['class' => 'kp-angka']),
                    TextInput::make('nilai_bakat')->label('Bakat')
                        ->numeric()->minValue(0)->maxValue(100)->inputMode('numeric')
                        ->extraAttributes(['class' => 'kp-angka']),
                    TextInput::make('nilai_komunikasi')->label('Komunikasi')
                        ->numeric()->minValue(0)->maxValue(100)->inputMode('numeric')
                        ->extraAttributes(['class' => 'kp-angka']),
                ])
                ->columns(['default' => 3])
                ->hiddenOn('create')
                ->columnSpanFull(),

            Section::make('Pelaksanaan')
                ->schema([
                    DatePicker::make('tanggal')
                        ->label('Tanggal wawancara')
                        ->native(false)
                        ->displayFormat('d M Y')
                        ->default(fn () => now()->toDateString()),

                    TextInput::make('penilai')
                        ->label('Nama penguji / pewawancara')
                        ->maxLength(120)
                        ->disabled()
                        ->dehydrated(false)
                        ->default(fn (?SpmbWawancara $record): ?string => $record?->penilai ?: auth()->user()?->name)
                        ->helperText('Otomatis mengikuti akun yang sedang login.'),

                    Textarea::make('catatan')
                        ->label('Catatan (opsional)')
                        ->rows(2)
                        ->maxLength(400)
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->hiddenOn('create')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('registration.nomor')
                    ->label('Pendaftar')
                    ->weight('bold')
                    ->description(fn (SpmbWawancara $r): string => $r->registration?->nama_siswa ?? '—')
                    ->searchable(['registration.nomor', 'registration.nama_siswa'])
                    ->sortable(),

                TextColumn::make('skor_wawancara')
                    ->label('Nilai')
                    ->badge()
                    ->placeholder('—')
                    ->formatStateUsing(fn ($state): string => $state === null ? '—' : (string) $state)
                    ->color(fn ($state): string => match (true) {
                        $state === null => 'gray',
                        $state >= 85 => 'success',
                        $state >= 70 => 'warning',
                        default => 'danger',
                    })
                    ->description(fn (SpmbWawancara $r): string => 'M '.($r->nilai_minat ?? '–').' · B '.($r->nilai_bakat ?? '–'))
                    ->sortable(),

                TextColumn::make('penilai')
                    ->label('Penguji')
                    ->placeholder('—')
                    ->grow(false),

                IconColumn::make('lengkap')
                    ->label('Lengkap')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-minus-circle')
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->tooltip(fn (SpmbWawancara $r): string => $r->lengkap ? 'Semua aspek terisi' : 'Masih ada aspek kosong'),
            ])
            ->filters([
                Filter::make('belum_lengkap')
                    ->label('Belum lengkap')
                    ->query(fn ($query) => $query->where(fn ($q) => $q
                        ->whereNull('nilai_minat')->orWhereNull('nilai_bakat')->orWhereNull('nilai_komunikasi')))
                    ->toggle(),

                Filter::make('sudah_lengkap')
                    ->label('Sudah lengkap')
                    ->query(fn ($query) => $query
                        ->whereNotNull('nilai_minat')->whereNotNull('nilai_bakat')->whereNotNull('nilai_komunikasi'))
                    ->toggle(),
            ])
            ->recordActions([
                EditAction::make()->label('Nilai')->icon('heroicon-o-pencil-square'),
                DeleteAction::make()->label('Hapus'),
            ])
            ->emptyStateHeading('Belum ada nilai wawancara')
            ->emptyStateDescription('Tekan "Input wawancara" lalu masukkan nomor pendaftaran siswa (SPMB-2027-0001).')
            ->emptyStateIcon('heroicon-o-chat-bubble-left-right');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSpmbWawancaras::route('/'),
            'create' => Pages\CreateSpmbWawancara::route('/create'),
            'edit' => Pages\EditSpmbWawancara::route('/{record}/edit'),
        ];
    }
}
