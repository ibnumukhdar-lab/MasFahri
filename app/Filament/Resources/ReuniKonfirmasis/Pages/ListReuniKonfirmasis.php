<?php

namespace App\Filament\Resources\ReuniKonfirmasis\Pages;

use App\Filament\Resources\ReuniKonfirmasis\ReuniKonfirmasiResource;
use App\Models\ReuniKonfirmasi;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListReuniKonfirmasis extends ListRecords
{
    protected static string $resource = ReuniKonfirmasiResource::class;

    public function getTitle(): string
    {
        return 'Konfirmasi Reuni Alumni';
    }

    public function getSubheading(): ?string
    {
        $hadir = ReuniKonfirmasi::whereNotNull('hadir_pada')->count();

        return ReuniKonfirmasi::count().' konfirmasi · '.ReuniKonfirmasi::totalOrang().' orang · '.$hadir.' sudah check-in';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh_csv')
                ->label('Unduh CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(fn (): string => route('reuni.csv')),

            Action::make('halaman_publik')
                ->label('Buka halaman undangan')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('reuni.index'))
                ->openUrlInNewTab(),
        ];
    }
}
