<?php

namespace App\Filament\Resources\SpmbWawancaras\Pages;

use App\Filament\Resources\SpmbWawancaras\SpmbWawancaraResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSpmbWawancara extends EditRecord
{
    protected static string $resource = SpmbWawancaraResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        // Tombol simpan menempel di bawah layar.
        static::stickyFormActions();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    /** Nama penguji SELALU akun yang menyimpan, bukan isian manual. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['penilai'] = auth()->user()?->name;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Hapus nilai'),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction()
                ->label('Simpan nilai')
                ->icon('heroicon-o-check')
                ->extraAttributes(['style' => 'min-height:46px;padding-inline:22px']),

            Action::make('simpanLanjut')
                ->label('Simpan & siswa lain')
                ->icon('heroicon-o-forward')
                ->color('gray')
                ->extraAttributes(['style' => 'min-height:46px'])
                ->action(function (): void {
                    $this->save(shouldRedirect: false);

                    $segar = $this->getRecord()->fresh();

                    Notification::make()
                        ->title('Nilai wawancara tersimpan')
                        ->body(($segar?->registration?->nomor ?? '—').' — nilai: '.($segar?->skor_wawancara ?? '—'))
                        ->success()
                        ->send();

                    $this->redirect(static::getResource()::getUrl('index'));
                }),

            $this->getCancelFormAction()->label('Batal'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        $record = $this->getRecord();
        $nama = $record?->registration?->nama_siswa;

        return 'Nilai wawancara '.($record?->skor_wawancara ?? '—').' tersimpan'.($nama ? ' · '.$nama : '');
    }
}
