<?php

namespace App\Filament\Reseller\Pages;

use Filament\Pages\Page;

class Dashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'Dashboard';
    protected static ?string $title = 'Dashboard Reseller';
    protected static string $view = 'filament.reseller.pages.dashboard';
    protected static ?int $navigationSort = 1;

    public function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Reseller\Widgets\ResellerStatsWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|string|array
    {
        return 4;
    }
}
