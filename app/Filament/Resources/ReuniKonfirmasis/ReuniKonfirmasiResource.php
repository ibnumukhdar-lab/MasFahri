<?php

namespace App\Filament\Resources\ReuniKonfirmasis;

use App\Filament\Resources\ReuniKonfirmasis\Pages\ListReuniKonfirmasis;
use App\Filament\Resources\ReuniKonfirmasis\Tables\ReuniKonfirmasisTable;
use App\Models\ReuniKonfirmasi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Daftar konfirmasi kehadiran Reuni Alumni (diisi alumni lewat /reuni-alumni).
 * Panitia hanya melihat, menandai kehadiran hari H, dan mengunduh CSV.
 */
class ReuniKonfirmasiResource extends Resource
{
    protected static ?string $slug = 'reuni-alumni';

    protected static ?string $model = ReuniKonfirmasi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Alumni';

    protected static ?string $navigationLabel = 'Reuni Alumni';

    protected static ?string $modelLabel = 'Konfirmasi reuni';

    protected static ?string $pluralModelLabel = 'Konfirmasi Reuni Alumni';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'nama';

    /** Data hanya masuk dari formulir publik. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $jumlah = static::getModel()::count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'gray';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Jumlah alumni yang sudah konfirmasi';
    }

    public static function table(Table $table): Table
    {
        return ReuniKonfirmasisTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReuniKonfirmasis::route('/'),
        ];
    }
}
