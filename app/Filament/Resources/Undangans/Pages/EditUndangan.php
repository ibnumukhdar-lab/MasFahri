<?php

namespace App\Filament\Resources\Undangans\Pages;

use App\Filament\Resources\Undangans\UndanganResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUndangan extends EditRecord
{
    protected static string $resource = UndanganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('buka')
                ->label('Buka undangan')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => $this->getRecord()->tautan)
                ->openUrlInNewTab(),

            Action::make('salin_teks')
                ->label('Salin teks undangan')
                ->icon('heroicon-o-clipboard-document')
                ->color('gray')
                ->alpineClickHandler(fn (): string => $this->getRecord()->skripSalinTeks()),

            Action::make('bagikan')
                ->label('Bagikan ke WA')
                ->icon('heroicon-o-share')
                ->color('success')
                ->url(fn () => $this->getRecord()->tautan_wa_umum)
                ->openUrlInNewTab(),

            DeleteAction::make(),
        ];
    }
}
