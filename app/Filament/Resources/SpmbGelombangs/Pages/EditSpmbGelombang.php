<?php

namespace App\Filament\Resources\SpmbGelombangs\Pages;

use App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource;
use App\Models\SpmbJadwalTes;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSpmbGelombang extends EditRecord
{
    protected static string $resource = SpmbGelombangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Tombol cepat: tambah SATU jadwal tanpa harus menggulir ke bagian bawah.
            Action::make('tambahJadwal')
                ->label('Tambah jadwal tes')
                ->icon('heroicon-o-calendar-days')
                ->color('success')
                ->modalHeading('Tambah jadwal tes')
                ->modalDescription('Menambah satu tahapan pada tanggal tertentu. Untuk beberapa tahapan sekaligus pada satu hari, gunakan tombol “Atur hari tes” di bagian “Hari tes & tahapannya” di bawah halaman ini.')
                ->modalSubmitActionLabel('Simpan jadwal')
                ->schema([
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
                        ->required(),

                    TextInput::make('tempat')
                        ->label('Tempat / media (opsional)')
                        ->placeholder('Kampus SMA IT Arafah / CBT daring')
                        ->maxLength(120),

                    Toggle::make('aktif')
                        ->label('Tampilkan di situs')
                        ->default(true)
                        ->inline(false),
                ])
                ->action(function (array $data): void {
                    $urut = (int) ($this->record->jadwalTes()->max('urut') ?? 0) + 1;

                    SpmbJadwalTes::create([
                        'gelombang_id' => $this->record->id,
                        'jenis'        => $data['jenis'],
                        'nama'         => $data['nama'],
                        'tanggal'      => $data['tanggal'],
                        'tempat'       => $data['tempat'] ?: null,
                        'aktif'        => (bool) ($data['aktif'] ?? true),
                        'urut'         => $urut,
                    ]);

                    Notification::make()
                        ->title('Jadwal tes ditambahkan')
                        ->body($data['nama'] . ' · ' . $data['tanggal'])
                        ->success()
                        ->send();
                }),

            Action::make('peserta')
                ->label('Peserta & hari tes')
                ->icon('heroicon-o-users')
                ->color('info')
                ->url(fn (): string => SpmbGelombangResource::getUrl('peserta', ['record' => $this->record])),

            DeleteAction::make()
                ->requiresConfirmation()
                ->modalDescription('Jadwal tes pada gelombang ini ikut terhapus. Pendaftar yang sudah tercatat tetap ada.'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Gelombang diperbarui';
    }
}
