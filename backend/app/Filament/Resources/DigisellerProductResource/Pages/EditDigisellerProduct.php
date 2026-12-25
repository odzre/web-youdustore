<?php

namespace App\Filament\Resources\DigisellerProductResource\Pages;

use App\Filament\Resources\DigisellerProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDigisellerProduct extends EditRecord
{
    protected static string $resource = DigisellerProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
