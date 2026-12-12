<?php

namespace App\Filament\Resources\SpmbGelombangs\Pages;

use App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource;
use App\Models\SpmbJadwalTes;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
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
            // SATU tombol, satu konsep: pilih TANGGAL, centang tes yang
            // dilaksanakan hari itu. Tidak ada lagi menambah jenis satu per satu.
            Action::make('tambahHariTes')
                ->label('Tambah jadwal tes')
                ->icon('heroicon-o-calendar-days')
                ->color('success')
                ->modalHeading('Tambah hari tes')
                ->modalDescription('Pilih tanggalnya, lalu centang tes apa saja yang dilaksanakan pada hari itu. Satu tanggal boleh berisi beberapa tes sekaligus.')
                ->modalSubmitActionLabel('Simpan hari tes')
                ->schema([
                    DatePicker::make('tanggal')
                        ->label('Tanggal hari tes')
                        ->native(false)
                        ->displayFormat('d F Y')
                        ->required(),

                    CheckboxList::make('tahapan')
                        ->label('Tes yang dilaksanakan hari itu')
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
                        $this->record,
                        $data['tanggal'],
                        array_values($data['tahapan'] ?? []),
                        $data['tempat'] ?: null,
                        (bool) ($data['aktif'] ?? true),
                    );

                    Notification::make()
                        ->title('Hari tes disimpan')
                        ->body("Tanggal {$data['tanggal']}: {$hasil['dibuat']} tes baru, {$hasil['diperbarui']} diperbarui, {$hasil['dicabut']} dicabut.")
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
