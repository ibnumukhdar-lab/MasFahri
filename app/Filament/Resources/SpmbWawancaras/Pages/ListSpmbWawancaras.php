<?php

namespace App\Filament\Resources\SpmbWawancaras\Pages;

use App\Filament\Resources\SpmbWawancaras\SpmbWawancaraResource;
use App\Models\Registration;
use App\Models\SpmbWawancara;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use App\Support\KartuPeserta;

class ListSpmbWawancaras extends ListRecords
{
    protected static string $resource = SpmbWawancaraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('inputWawancara')
                ->label('Input wawancara')
                ->icon('heroicon-o-magnifying-glass-plus')
                ->color('primary')
                ->modalHeading('Input nilai wawancara')
                ->modalDescription('Ketik nomor registrasi pendaftaran siswa, lalu tekan Oke — langsung masuk ke halaman wawancara siswa itu.')
                ->modalSubmitActionLabel('Oke, buka wawancara')
                ->modalWidth('md')
                ->schema([
                    TextInput::make('nomor')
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
                                .($sudah ? ' · nilai sudah ada, akan dibuka untuk diubah' : ' · belum diwawancarai');
                        }),
                ])
                ->action(function (array $data) {
                    $registrasi = Registration::cariNomor($data['nomor'] ?? null);

                    if (! $registrasi) {
                        Notification::make()
                            ->title('Nomor tidak ditemukan')
                            ->body('Pastikan nomor pendaftaran benar, contoh: SPMB-2027-0001.')
                            ->danger()
                            ->send();

                        return null;
                    }

                    $wawancara = SpmbWawancara::firstOrCreate(
                        ['registration_id' => $registrasi->id],
                        ['penilai' => auth()->user()?->name, 'tanggal' => now()->toDateString()],
                    );

                    return redirect(SpmbWawancaraResource::getUrl('edit', ['record' => $wawancara->id]));
                }),
        ];
    }
}
