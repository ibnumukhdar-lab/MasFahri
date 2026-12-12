<?php

namespace App\Filament\Resources\SpmbGelombangs\RelationManagers;

use App\Models\SpmbJadwalTes;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

/**
 * Hari tes masuk milik satu gelombang.
 *
 * Sejak 1 Des 2026 (arahan Fahri) JAM TIDAK PERLU DIISI: satu tanggal = satu
 * hari tes, dan panitia cukup MENCENTANG tahapan apa saja yang dilaksanakan
 * pada hari itu (Tes akademik / BTQ / Wawancara). Semua tahapan pada tanggal
 * tersebut boleh dikerjakan sepanjang hari itu.
 */
class JadwalTesRelationManager extends RelationManager
{
    protected static string $relationship = 'jadwalTes';

    protected static ?string $title = 'Hari tes & tahapannya';

    protected static ?string $modelLabel = 'Tahapan tes';

    protected static ?string $pluralModelLabel = 'Tahapan tes';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('jenis')
                    ->label('Tahapan')
                    ->options(SpmbJadwalTes::JENIS)
                    ->default('akademik')
                    ->required()
                    ->native(false),

                TextInput::make('nama')
                    ->label('Nama kegiatan')
                    ->placeholder('Tes Potensi Akademik & Minat Bakat')
                    ->required()
                    ->maxLength(120),

                DatePicker::make('tanggal')
                    ->label('Tanggal (hari tes)')
                    ->native(false)
                    ->displayFormat('d F Y')
                    ->required()
                    ->helperText('Semua tahapan pada tanggal yang sama boleh dikerjakan sepanjang hari itu.'),

                TextInput::make('tempat')
                    ->label('Tempat / media')
                    ->placeholder('Kampus SMA IT Arafah / CBT daring')
                    ->maxLength(120),

                Toggle::make('aktif')
                    ->label('Tampilkan di situs')
                    ->default(true)
                    ->inline(false),

                Textarea::make('keterangan')
                    ->label('Keterangan')
                    ->rows(2)
                    ->maxLength(400)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->defaultSort('tanggal')
            ->groups([
                Group::make('tanggal')
                    ->label('Hari tes')
                    ->date()
                    ->collapsible(),
            ])
            ->defaultGroup('tanggal')
            ->columns([
                TextColumn::make('nama')
                    ->label('Tahapan')
                    ->wrap()
                    ->description(fn (SpmbJadwalTes $r): ?string => $r->tempat),

                TextColumn::make('jenis_label')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn (SpmbJadwalTes $r): string => match ($r->jenis) {
                        'akademik' => 'primary',
                        'btq' => 'success',
                        'wawancara' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('paket_count')
                    ->label('Paket CBT')
                    ->counts('paket')
                    ->badge()
                    ->color(fn ($state): string => $state > 0 ? 'success' : 'gray'),

                IconColumn::make('aktif')
                    ->label('Tampil')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                Action::make('aturHariTes')
                    ->label('Tambah / atur hari tes')
                    ->icon('heroicon-o-calendar-days')
                    ->color('primary')
                    ->modalHeading('Atur hari tes')
                    ->modalDescription('Pilih tanggal, lalu centang tahapan yang dilaksanakan hari itu. Jam tidak perlu diisi — seluruh tahapan bisa dilakukan sepanjang hari tersebut.')
                    ->modalSubmitActionLabel('Simpan hari tes')
                    ->schema([
                        DatePicker::make('tanggal')
                            ->label('Tanggal hari tes')
                            ->native(false)
                            ->displayFormat('d F Y')
                            ->required(),

                        CheckboxList::make('tahapan')
                            ->label('Tahapan yang dilaksanakan hari itu')
                            ->options([
                                'akademik' => 'Tes akademik (CBT)',
                                'btq' => "Baca Tulis Al-Qur'an",
                                'wawancara' => 'Wawancara minat & bakat',
                            ])
                            ->default(['akademik', 'btq', 'wawancara'])
                            ->columns(1)
                            ->required(),

                        TextInput::make('tempat')
                            ->label('Tempat / media (opsional)')
                            ->placeholder('Kampus SMA IT Arafah / CBT daring')
                            ->maxLength(120),

                        Toggle::make('aktif')
                            ->label('Langsung tampilkan di situs')
                            ->default(true)
                            ->inline(false),
                    ])
                    ->action(function (array $data): void {
                        $hasil = SpmbJadwalTes::simpanHariTes(
                            $this->getOwnerRecord(),
                            $data['tanggal'],
                            array_values($data['tahapan'] ?? []),
                            $data['tempat'] ?: null,
                            (bool) ($data['aktif'] ?? true),
                        );

                        Notification::make()
                            ->title('Hari tes disimpan')
                            ->body("Tanggal {$data['tanggal']}: {$hasil['dibuat']} tahapan baru, {$hasil['diperbarui']} diperbarui, {$hasil['dicabut']} dicabut. Tanpa jam — seluruh tahapan bisa dilakukan sepanjang hari itu.")
                            ->success()
                            ->send();
                    }),

            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada hari tes')
            ->emptyStateDescription('Klik "Atur hari tes", pilih tanggal, lalu centang tahapan yang dilaksanakan hari itu — tidak perlu mengisi jam.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
    }
}
