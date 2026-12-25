<?php

namespace App\Filament\Resources\GameResource\Pages;

use App\Filament\Resources\GameResource;
use App\Exports\GameExport;
use App\Imports\GameImport;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Filament\Forms\Components\FileUpload;

class ListGames extends ListRecords
{
    protected static string $resource = GameResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

            // ✅ Export Excel Button
            Action::make('Export Excel')
                ->action(fn() => Excel::download(new GameExport, 'games.xlsx'))
                ->color('success')
                ->icon('heroicon-o-arrow-down-tray'),

            // ✅ Import Excel Button
            Action::make('Import Excel')
                ->form([
                    FileUpload::make('file')
                        ->label('Upload Excel (.xlsx)')
                        ->required()
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel'
                        ])
                        ->storeFiles(false),
                ])
                ->action(function (array $data) {
                    /** @var TemporaryUploadedFile $file */
                    $file = $data['file'];
                    $import = new GameImport();
                    Excel::import($import, $file);

                    $message = "Import selesai: " . $import->imported . " berhasil, " . $import->skipped . " dilewati";
                    if (!empty($import->errors)) {
                        $message .= ", " . count($import->errors) . " error";
                    }

                    Notification::make()
                        ->title($message)
                        ->success()
                        ->send();
                })
                ->color('primary')
                ->icon('heroicon-o-arrow-up-tray'),
        ];
    }
}
