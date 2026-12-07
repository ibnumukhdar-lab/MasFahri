<?php

namespace App\Filament\Resources\SpmbGelombangs\Pages;

use App\Filament\Resources\SpmbGelombangs\SpmbGelombangResource;
use App\Models\Registration;
use App\Models\SpmbGelombang;
use App\Support\PesertaTes;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;

/**
 * Halaman "Peserta & hari tes" satu gelombang.
 *
 * Menjawab pertanyaan panitia: siapa saja yang sudah masuk tahap tes, mereka
 * dites hari apa, dan sudah selesai CBT atau belum. Peserta TIDAK diinput manual —
 * otomatis terdata begitu pendaftar menyelesaikan formulir (status → tahap tes).
 */
class PesertaGelombang extends Page
{
    protected static string $resource = SpmbGelombangResource::class;

    protected string $view = 'filament.resources.spmb-gelombangs.peserta';

    /** Sengaja bukan $record: nama itu dipakai Filament untuk binding otomatis. */
    public SpmbGelombang $gelombang;

    public function mount(int|string $record): void
    {
        $this->gelombang = SpmbGelombang::findOrFail((int) $record);
    }

    public function getRecord(): SpmbGelombang
    {
        return $this->gelombang;
    }

    public function getTitle(): string
    {
        return 'Peserta & hari tes · '.$this->gelombang->nama;
    }

    public function getHeading(): ?string
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('atur')
                ->label('Atur hari tes & tahapan')
                ->icon('heroicon-o-calendar-days')
                ->color('primary')
                ->url(fn (): string => SpmbGelombangResource::getUrl('edit', ['record' => $this->gelombang])),

            Action::make('atur_hari')
                ->label('Atur hari tes peserta')
                ->icon('heroicon-o-calendar-days')
                ->color('gray')
                ->tooltip('Buka daftar peserta gelombang ini untuk memindahkan seorang peserta ke hari tes tertentu')
                ->url(fn (): string => \App\Filament\Resources\Registrations\RegistrationResource::getUrl('index', [
                    'tab' => 'tes',
                    'gelombang' => $this->gelombang->id,
                ])),

            Action::make('pendaftaran')
                ->label('Daftar pendaftar gelombang ini')
                ->icon('heroicon-o-clipboard-document-list')
                ->color('gray')
                ->url(fn (): string => \App\Filament\Resources\Registrations\RegistrationResource::getUrl('index', [
                    'tab' => 'tes',
                    'gelombang' => $this->gelombang->id,
                ])),

            Action::make('kembali')
                ->label('Kembali ke daftar gelombang')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => SpmbGelombangResource::getUrl('index')),
        ];
    }

    protected function getViewData(): array
    {
        $gelombang = $this->gelombang;

        return [
            'g' => $gelombang,
            'ringkas' => PesertaTes::ringkas($gelombang),
            'hari' => PesertaTes::perHari($gelombang),
        ];
    }

    /**
     * Progres CBT seorang peserta: "2/3 paket · selesai".
     * Memakai paket yang BENAR-BENAR berlaku untuk gelombang pendaftar
     * (paket tertaut jadwal tes), sama seperti gerbang /spmb/tes.
     */
    public static function progresTeks(Registration $r): string
    {
        $paket = \App\Models\SpmbPaketSoal::untukPendaftar($r);

        if ($paket->isEmpty()) {
            return 'belum ada paket tes';
        }

        $selesai = $r->ujianSemua()
            ->where('status', 'selesai')
            ->whereIn('paket_id', $paket->pluck('id'))
            ->count();

        return $selesai.'/'.$paket->count().' paket'.($selesai >= $paket->count() ? ' · selesai' : '');
    }
}
