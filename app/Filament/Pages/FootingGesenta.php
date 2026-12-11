<?php

namespace App\Filament\Pages;

use App\Models\FootingSuara;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Kendali Footing GESENTA 2026: buka/tutup voting, lihat hasil, reset suara. */
class FootingGesenta extends Page
{
    protected string $view = 'filament.pages.footing-gesenta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?string $navigationLabel = 'Footing GESENTA';

    protected static ?string $title = 'Footing Penampilan GESENTA 2026';

    protected static ?int $navigationSort = 11;

    public static function canAccess(): bool
    {
        $pengguna = auth()->user();

        return $pengguna && in_array($pengguna->peran, ['super_admin', 'admin', 'operator_website'], true);
    }

    public function getHasilProperty(): array
    {
        return FootingSuara::hasil();
    }

    public function getStatusProperty(): string
    {
        return FootingSuara::status();
    }

    public function buka(): void
    {
        FootingSuara::buka();
        $this->dispatch('notifikasi', pesan: 'Voting dibuka.');
    }

    public function tutup(): void
    {
        FootingSuara::tutup();
        $this->dispatch('notifikasi', pesan: 'Voting ditutup.');
    }

    public function resetSuara(): void
    {
        FootingSuara::query()->delete();
        $this->dispatch('notifikasi', pesan: 'Semua suara dihapus.');
    }
}
