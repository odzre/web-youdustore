<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\File;
use Filament\Forms\Actions\Action;

class LogViewer extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Log Viewer';
    protected static string $view = 'filament.pages.log-viewer';
    
    protected static ?string $navigationGroup = 'Manajemen Website';

    public function getLogs()
    {
        $logFile = storage_path('logs/laravel.log');

        if (!File::exists($logFile)) {
            return ['Log file not found'];
        }

        $maxLines = 500; // hanya baris terbaru, hemat memori

        $file = new \SplFileObject($logFile, 'r');
        $file->seek(PHP_INT_MAX);
        $total = $file->key();
        $file->seek(max(0, $total - $maxLines));

        $lines = [];
        while (!$file->eof()) {
            $lines[] = rtrim($file->current(), "\r\n");
            $file->next();
        }

        return array_reverse($lines); // Menampilkan dari terbaru ke lama
    }

    public function clearLog()
    {
        $logFile = storage_path('logs/laravel.log');
        
        // Hapus isi file log
        if (File::exists($logFile)) {
            File::put($logFile, ''); // Clear file log
        }

        // Kembalikan tampilan log setelah penghapusan
       // $this->notify('success', 'Log file has been cleared.');
    }
}
