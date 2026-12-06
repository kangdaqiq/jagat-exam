<?php

namespace App\Filament\Resources\HasilUjians\Pages;

use App\Filament\Resources\HasilUjians\HasilUjianResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ListHasilUjians extends ListRecords
{
    protected static string $resource = HasilUjianResource::class;

    protected static ?string $title = 'Rekapitulasi & Hasil Nilai Ujian';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cetakSemuaRekapNilai')
                ->label('Cetak Semua Rekap Nilai')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->action(function () {
                    $query = $this->getFilteredSortedTableQuery() ?? $this->getFilteredTableQuery();
                    $ids = $query
                        ? $query->pluck('ujians.id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all()
                        : [];

                    if (empty($ids)) {
                        Notification::make()
                            ->title('Tidak Ada Data Ujian')
                            ->body('Belum ada data hasil ujian yang dapat dicetak sesuai filter saat ini.')
                            ->warning()
                            ->send();
                        return;
                    }

                    if (count($ids) > 150) {
                        $batchKey = Str::random(16);
                        session()->put("rekap_bulk_ids_{$batchKey}", $ids);
                        return redirect()->route('hasil-ujian.print-bulk', ['batch' => $batchKey]);
                    }

                    return redirect()->route('hasil-ujian.print-bulk', [
                        'ids' => implode(',', $ids),
                    ]);
                }),
        ];
    }
}


