<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListRegistrations extends ListRecords
{
    protected static string $resource = RegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Pendaftaran dibuat dari formulir publik, bukan dari panel.
        ];
    }

    public function getTabs(): array
    {
        // Satu query untuk semua jumlah: tab harus menampilkan hitungan setiap tahapan.
        $jumlah = Registration::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $n = fn (string $status): int => (int) ($jumlah[$status] ?? 0);

        return [
            'semua' => Tab::make('Semua')
                ->badge(fn (): int => Registration::count()),

            'baru' => Tab::make('Belum terverifikasi')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'baru'))
                ->badge(fn (): int => $n('baru'))
                ->badgeColor('warning'),

            'dihubungi' => Tab::make('Dihubungi')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'dihubungi'))
                ->badge(fn (): int => $n('dihubungi'))
                ->badgeColor('gray'),

            'lengkapi_formulir' => Tab::make('Lengkapi formulir')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'lengkapi_formulir'))
                ->badge(fn (): int => $n('lengkapi_formulir'))
                ->badgeColor('warning'),

            'tes' => Tab::make('Tes')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'tes'))
                ->badge(fn (): int => $n('tes'))
                ->badgeColor('info'),

            'diterima' => Tab::make('Diterima')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'diterima'))
                ->badge(fn (): int => $n('diterima'))
                ->badgeColor('success'),

            'ditolak' => Tab::make('Ditolak')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ditolak'))
                ->badge(fn (): int => $n('ditolak'))
                ->badgeColor('danger'),
        ];
    }
}
