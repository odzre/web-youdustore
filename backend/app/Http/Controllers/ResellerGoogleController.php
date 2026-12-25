<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class ResellerGoogleController extends Controller
{
    /**
     * Arahkan user ke halaman login Google (OAuth redirect penuh).
     * Lebih andal di semua device dibanding One Tap / popup.
     */
    public function redirect(Request $request)
    {
        try {
            return Socialite::driver('google')
                ->scopes(['openid', 'profile', 'email'])
                ->with(['prompt' => 'select_account'])
                ->redirect();
        } catch (\Throwable $e) {
            Log::error('❌ [RESELLER GOOGLE] Redirect gagal: ' . $e->getMessage());
            return redirect()
                ->to('/reseller/login')
                ->with('google_error', 'Gagal memulai login Google: ' . $e->getMessage());
        }
    }

    /**
     * Callback dari Google — tukar code, login/daftar user, lalu masuk panel reseller.
     */
    public function callback(Request $request)
    {
        // User menolak / ada error dari Google
        if ($request->has('error')) {
            $msg = $request->query('error_description') ?? $request->query('error');
            return redirect()->to('/reseller/login')->with('google_error', 'Login Google dibatalkan: ' . $msg);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::error('❌ [RESELLER GOOGLE] Callback gagal: ' . $e->getMessage());
            return redirect()->to('/reseller/login')->with('google_error', 'Gagal memproses login Google: ' . $e->getMessage());
        }

        $email = $googleUser->getEmail();
        $name  = $googleUser->getName() ?: ($googleUser->getNickname() ?: 'User');

        if (!$email) {
            return redirect()->to('/reseller/login')->with('google_error', 'Email Google tidak ditemukan.');
        }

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

        if (empty($user->username)) {
            $user->username = $this->generateUniqueUsername($email);
            $user->save();
        }

        if (!$user->apikey) {
            $user->apikey = Str::uuid();
            $user->save();
        }

        // Cek akses panel (sama seperti Login::loginWithGoogle)
        $panel = filament()->getPanel('reseller');
        if (!$user->canAccessPanel($panel)) {
            return redirect()
                ->to('/reseller/login')
                ->with('google_error', 'Role Anda (' . $user->role . ') tidak diizinkan mengakses Reseller Dashboard.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($panel->getUrl());
    }

    private function generateUniqueUsername(string $email): string
    {
        $base = Str::before($email, '@');
        $username = Str::slug($base, '');

        if ($username === '') {
            $username = 'user';
        }

        $count = 0;
        $original = $username;
        while (User::where('username', $username)->exists()) {
            $count++;
            $username = $original . $count;
        }

        return $username;
    }
}
