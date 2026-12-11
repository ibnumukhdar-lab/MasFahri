<?php

namespace App\Filament\Resources\Undangans;

use App\Filament\Resources\Undangans\Pages\CreateUndangan;
use App\Filament\Resources\Undangans\Pages\EditUndangan;
use App\Filament\Resources\Undangans\Pages\ListUndangans;
use App\Filament\Resources\Undangans\Schemas\UndanganForm;
use App\Filament\Resources\Undangans\Tables\UndangansTable;
use App\Models\Undangan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * TAMU UNDANGAN GESENTA 2026 — setiap baris punya tautan pribadi
 * /undangan/gesenta:<slug> yang bisa disalin & dikirim lewat WhatsApp.
 */
class UndanganResource extends Resource
{
    protected static ?string $model = Undangan::class;

    protected static ?string $slug = 'undangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?string $navigationLabel = 'Undangan GESENTA';

    protected static ?string $modelLabel = 'Tamu undangan';

    protected static ?string $pluralModelLabel = 'Tamu undangan';

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'nama_tamu';

    public static function getNavigationBadge(): ?string
    {
        $n = Undangan::where('aktif', true)->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        return UndanganForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UndangansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListUndangans::route('/'),
            'create' => CreateUndangan::route('/create'),
            'edit'   => EditUndangan::route('/{record}/edit'),
        ];
    }
}
