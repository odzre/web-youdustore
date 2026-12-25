<?php

namespace App\Filament\Reseller\Pages;

use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class Keamanan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Keamanan';
    protected static ?string $title = 'Keamanan & Credentials';
    protected static string $view = 'filament.reseller.pages.keamanan';
    protected static ?int $navigationSort = 7;

    public function getApiKey(): string
    {
        return auth()->user()->apikey ?? 'Belum ada API Key';
    }

    public function getXApiKey(): string
    {
        return env('API_ACCESS_KEY', '-');
    }

    public function getApiBaseUrl(): string
    {
        return rtrim(config('app.url', 'https://api.example.com'), '/') . '/api/v1';
    }

    public function regenerateApiKey(): void
    {
        $user = auth()->user();
        $user->update(['apikey' => Str::uuid()->toString()]);

        Notification::make()
            ->title('API Key berhasil di-regenerate!')
            ->body('API Key lama sudah tidak berlaku.')
            ->success()
            ->send();
    }
}
