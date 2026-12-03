<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Support\KelengkapanFormulir;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;

/**
 * Halaman khusus panitia: cek kelengkapan formulir seorang pendaftar.
 *
 * Menampilkan seluruh isian formulir (data pribadi, ayah, ibu, pas foto)
 * dengan tanda terisi/kosong, berikut biodata tambahan dari Area Pendaftar.
 */
class KelengkapanRegistration extends Page
{
    protected static string $resource = RegistrationResource::class;

    protected string $view = 'filament.resources.registrations.kelengkapan';

    /** Sengaja BUKAN bernama $record: nama itu dipakai Filament untuk binding otomatis. */
    public Registration $pendaftar;

    public function mount(int|string $record): void
    {
        $this->pendaftar = Registration::query()
            ->with(['formulir', 'gelombang', 'biodata'])
            ->findOrFail((int) $record);
    }

    public function getRecord(): Registration
    {
        return $this->pendaftar;
    }

    public function getTitle(): string
    {
        return 'Kelengkapan data · '.$this->pendaftar->nomor;
    }

    public function getSubheading(): ?string
    {
        return $this->pendaftar->nama_siswa.' · '.($this->pendaftar->minat_program ?: 'jalur belum dipilih');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('isi_formulir')
                ->label('Lengkapi isian formulir')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('success')
                ->url(fn (): string => RegistrationResource::getUrl('kelengkapan', ['record' => $this->pendaftar]).'#ubah-formulir'),

            Action::make('ubah')
                ->label('Ubah data pendaftar')
                ->icon('heroicon-o-pencil-square')
                ->url(fn (): string => RegistrationResource::getUrl('edit', ['record' => $this->pendaftar])),

            Action::make('detail')
                ->label('Lihat detail pendaftaran')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn (): string => RegistrationResource::getUrl('view', ['record' => $this->pendaftar])),

            Action::make('kembali')
                ->label('Kembali ke daftar')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => RegistrationResource::getUrl('index')),
        ];
    }

    protected function getViewData(): array
    {
        $formulir = $this->pendaftar->formulir;

        return [
            'r' => $this->pendaftar,
            'formulir' => $formulir,
            'ringkas' => KelengkapanFormulir::ringkas($formulir),
            'pribadi' => KelengkapanFormulir::PRIBADI,
            'ayah' => KelengkapanFormulir::AYAH,
            'ibu' => KelengkapanFormulir::IBU,
            'label' => KelengkapanFormulir::LABEL,
            'biodata' => $this->pendaftar->biodata,
        ];
    }
}
