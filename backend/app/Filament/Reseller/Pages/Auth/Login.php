<?php

namespace App\Filament\Reseller\Pages\Auth;

use App\Models\User;
use Filament\Pages\Auth\Login as BaseLogin;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Attributes\On;

class Login extends BaseLogin
{
    protected static string $view = 'filament.reseller.pages.auth.login';

    public ?string $googleCredential = null;

    #[On('google-login')]
    public function loginWithGoogle(string $credential): void
    {
        try {
            // Decode Google JWT token
            $response = Http::get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $credential,
            ]);

            if ($response->failed()) {
                Notification::make()
                    ->title('Login Google Gagal')
                    ->body('Token tidak valid.')
                    ->danger()
                    ->send();
                return;
            }

            $googleUser = $response->json();
            $email = $googleUser['email'] ?? null;
            $name = $googleUser['name'] ?? ($googleUser['given_name'] ?? 'User');

            if (!$email) {
                Notification::make()
                    ->title('Login Google Gagal')
                    ->body('Email tidak ditemukan.')
                    ->danger()
                    ->send();
                return;
            }

            // Cari atau buat user
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'     => $name,
                    'username' => $this->generateUniqueUsername($email),
                    'role'     => 'basic',
                    'saldo'    => 0,
                    'status'   => 'Active',
                    'password' => Hash::make(Str::random(10)),
                    'apikey'   => Str::uuid(),
                ]
            );

            // Cek akses panel
            if (!$user->canAccessPanel(filament()->getCurrentPanel())) {
                Notification::make()
                    ->title('Akses Ditolak')
                    ->body('Role Anda (' . $user->role . ') tidak diizinkan mengakses Reseller Dashboard.')
                    ->danger()
                    ->send();
                return;
            }

            Auth::login($user);
            session()->regenerate();

            $this->redirect(filament()->getUrl());

        } catch (\Throwable $e) {
            Notification::make()
                ->title('Login Google Error')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    private function generateUniqueUsername(string $email): string
    {
        $base = Str::before($email, '@');
        $username = Str::slug($base, '');

        $count = 0;
        $original = $username;
        while (User::where('username', $username)->exists()) {
            $count++;
            $username = $original . $count;
        }

        return $username;
    }

    public function getGoogleClientId(): string
    {
        return env('GOOGLE_CLIENT_ID', '');
    }
}
