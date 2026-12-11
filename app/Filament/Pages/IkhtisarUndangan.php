<?php

namespace App\Filament\Pages;

use App\Models\Undangan;
use App\Support\RekapUndangan;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * IKHTISAR KONFIRMASI UNDANGAN GESENTA
 * Siapa yang siap hadir, siapa yang menyatakan tidak hadir, dan (untuk
 * undangan pribadi) siapa yang belum menjawab.
 */
class IkhtisarUndangan extends Page
{
    protected string $view = 'filament.pages.ikhtisar-undangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?string $navigationLabel = 'Ikhtisar Undangan';

    protected static ?string $title = 'Ikhtisar Konfirmasi Undangan';

    protected static ?int $navigationSort = 10;

    public string $kategori = '';

    public string $cari = '';

    public static function canAccess(): bool
    {
        $pengguna = auth()->user();

        return $pengguna && in_array($pengguna->peran, ['super_admin', 'admin', 'operator_website'], true);
    }

    public function getRingkasProperty(): array
    {
        return RekapUndangan::ringkas();
    }

    public function getHadirProperty()
    {
        return RekapUndangan::konfirmasi('hadir', $this->kategori, $this->cari);
    }

    public function getTidakProperty()
    {
        return RekapUndangan::konfirmasi('tidak', $this->kategori, $this->cari);
    }

    public function getBelumProperty()
    {
        return RekapUndangan::belum($this->kategori, $this->cari);
    }

    public function pilihKategori(string $kategori): void
    {
        $this->kategori = $this->kategori === $kategori ? '' : $kategori;
    }
}
