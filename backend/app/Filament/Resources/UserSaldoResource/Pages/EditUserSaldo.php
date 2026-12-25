<?php

namespace App\Filament\Resources\UserSaldoResource\Pages;

use App\Filament\Resources\UserSaldoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUserSaldo extends EditRecord
{
    protected static string $resource = UserSaldoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
