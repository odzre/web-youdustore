<?php

namespace App\Filament\Resources\SaldoLogResource\Pages;

use App\Filament\Resources\SaldoLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSaldoLog extends EditRecord
{
    protected static string $resource = SaldoLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
