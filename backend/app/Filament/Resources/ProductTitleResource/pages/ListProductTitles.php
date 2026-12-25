<?php

namespace App\Filament\Resources\ProductTitleResource\Pages;

use App\Filament\Resources\ProductTitleResource;
use Filament\Resources\Pages\ListRecords;

class ListProductTitles extends ListRecords
{
    protected static string $resource = ProductTitleResource::class;

    protected function getHeaderWidgets(): array
    {
        return [];
    }
}
