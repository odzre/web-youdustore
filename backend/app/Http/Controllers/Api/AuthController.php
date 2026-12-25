<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\SaldoLog;
use App\Models\Setting;
use Firebase\JWT\JWT;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\UserLogin;
use Jenssegers\Agent\Agent;
use Illuminate\Support\Facades\Log;
use App\Services\NotificationService;

class AuthController extends Controller
{
    public function googleAuth(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'name'  => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid data',
                'errors'  => $validator->errors(),
            ], 400);
        }

        $user = User::firstOrCreate(
            ['email' => $request->email],
            [
                'name'     => $request->name,
                'username' => $this->generateUniqueUsername($request->email),
                'role'     => 'basic',
                'saldo'    => 0,
                'status'   => 'Active',
                'password' => Hash::make(Str::random(10)),
                'apikey'   => Str::uuid(),
            ]
        );

        // Auto-fill username for existing users who don't have one yet
        if (empty($user->username)) {
            $user->username = $this->generateUniqueUsername($user->email);
            $user->save();
        }

        // ✅ Jika user sudah ada, tapi status bukan Active → tolak login
        if ($user->status !== 'Active') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif. Silakan hubungi admin untuk mengaktifkan kembali.',
            ], 403);
        }

        if (!$user->apikey) {
            $user->apikey = Str::uuid();
            $user->save();
        }

        $this->logUserLogin($request, $user);

        $payload = [
            'id'            => $user->id,
            'email'         => $user->email,
            'name'          => $user->name,
            'username'      => $user->username,
            'role'          => $user->role,
            'saldo'         => $user->saldo,
            'phone_number'  => $user->phone_number,
            'status'        => $user->status,
            'exp'           => now()->addDays(7)->timestamp,
        ];

        $token = JWT::encode($payload, config('nextauth.secret'), 'HS256');


        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'user' => [
                'id'            => $user->id,
                'email'         => $user->email,
                'name'          => $user->name,
                'username'      => $user->username,
                'role'          => $user->role,
                'saldo'         => $user->saldo,
                'apikey'        => $user->apikey,
                'phone_number'  => $user->phone_number,
                'status'        => $user->status,
            ],
            'token' => $token,
        ]);
    }

    public function sendOtp(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Login terlebih dahulu.',
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'phone_number' => ['required', 'regex:/^(62)[0-9]{8,13}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp tidak valid',
                'errors'  => $validator->errors(),
            ], 400);
        }

        // 🚫 Cek apakah nomor sudah digunakan user lain
        $exists = \App\Models\User::where('phone_number', $request->phone_number)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp sudah digunakan oleh akun lain.',
            ], 409);
        }

        // ✅ Kirim OTP
        $otp = random_int(1000, 9999);
        $notif = new \App\Services\NotificationService();
        $sent = $notif->sendOtp($request->phone_number, (string) $otp);

        return response()->json([
            'success' => $sent,
            'message' => $sent
                ? 'OTP dikirim ke WhatsApp kamu.'
                : 'Gagal mengirim OTP.',
            'otp' => app()->environment('local') ? $otp : null,
            'user' => [
                'id'    => $user->id,
                'email' => $user->email,
                'name'  => $user->name,
            ],
        ]);
    }


    public function updateProfile(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            Log::warning('❌ updateProfile gagal: user tidak terautentik.');
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Login terlebih dahulu.'
            ], 401);
        }

        Log::info('🟡 [updateProfile] Request diterima:', $request->all());

        $validator = Validator::make($request->all(), [
            'phone_number' => [
                'nullable',
                'regex:/^(62)[0-9]{8,13}$/',
                'unique:users,phone_number,' . $user->id
            ],
            'old_password' => ['nullable', 'string', 'min:6'],
            'new_password' => ['nullable', 'string', 'min:6'],
            'password'     => ['nullable', 'string', 'min:6'],
        ]);

        if ($validator->fails()) {
            Log::warning('⚠️ Validasi gagal pada updateProfile', [
                'errors' => $validator->errors()->toArray(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            Log::info('👤 [Before Save] Data user lama:', [
                'id' => $user->id,
                'phone_number' => $user->phone_number,
                'password_null' => empty($user->password),
            ]);

            // ✅ Update phone number
            if ($request->filled('phone_number')) {
                $exists = User::where('phone_number', $request->phone_number)
                    ->where('id', '!=', $user->id)
                    ->exists();

                if ($exists) {
                    Log::warning('⚠️ Nomor WhatsApp duplikat', [
                        'phone_number' => $request->phone_number,
                        'user_id' => $user->id,
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Nomor WhatsApp sudah digunakan oleh akun lain.'
                    ], 409);
                }

                $user->phone_number = $request->phone_number;
            }

            // ✅ Update password
            if ($request->filled('password')) {
                if (empty($user->password) || strlen($user->password) < 30) {
                    $user->password = Hash::make($request->password);
                }
            } elseif ($request->filled('new_password')) {
                Log::info('🧩 [Password Update Detected] Memverifikasi old_password.');
                if ($request->filled('old_password')) {
                    if (!Hash::check($request->old_password, $user->password)) {
                        Log::warning('🚫 Password lama tidak cocok', [
                            'user_id' => $user->id,
                        ]);

                        return response()->json([
                            'success' => false,
                            'message' => 'Kata sandi lama tidak cocok.'
                        ], 400);
                    }
                }

                $user->password = Hash::make($request->new_password);
            }

            $user->save();

            Log::info('✅ [After Save] Data user tersimpan:', [
                'id' => $user->id,
                'phone_number' => $user->phone_number,
                'updated_at' => now()->toDateTimeString(),
            ]);


            return response()->json([
                'success' => true,
                'message' => 'Profil berhasil diperbarui.',
                'user' => [
                    'id'           => $user->id,
                    'email'        => $user->email,
                    'name'         => $user->name,
                    'phone_number' => $user->phone_number,
                    'role'         => $user->role,
                    'saldo'        => $user->saldo,
                    'points'       => (int) $user->points,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('💥 [updateProfile] Gagal menyimpan profil', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan profil.',
            ], 500);
        }
    }




    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid data',
                'errors'  => $validator->errors(),
            ], 400);
        }

        // Validate reCAPTCHA
        if (!$this->validateRecaptcha($request->input('recaptcha_token'))) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi reCAPTCHA gagal.',
            ], 422);
        }

        // Determine if login is email or username
        $loginField = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($loginField, $request->login)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Username/email atau password salah'], 401);
        }

        if ($user->status !== 'Active') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif. Silakan hubungi admin untuk mengaktifkan kembali.',
            ], 403);
        }

        $this->logUserLogin($request, $user);

        $payload = [
            'id'            => $user->id,
            'email'         => $user->email,
            'name'          => $user->name,
            'username'      => $user->username,
            'role'          => $user->role,
            'saldo'         => $user->saldo,
            'points'        => (int) $user->points,
            'phone_number'  => $user->phone_number,
            'status'        => $user->status,
            'exp'           => now()->addDays(7)->timestamp,
        ];

        $token = JWT::encode($payload, config('nextauth.secret'), 'HS256');

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'user' => [
                'id'            => $user->id,
                'email'         => $user->email,
                'name'          => $user->name,
                'username'      => $user->username,
                'role'          => $user->role,
                'saldo'         => $user->saldo,
                'points'        => (int) $user->points,
                'apikey'        => $user->apikey,
                'phone_number'  => $user->phone_number,
                'status'        => $user->status,
            ],
            'token' => $token,
        ]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'         => 'required|string|max:100',
            'username'     => 'required|string|max:50|unique:users,username|regex:/^[a-zA-Z0-9_]+$/',
            'email'        => 'required|email|unique:users,email',
            'phone_number' => ['required', 'regex:/^(62)[0-9]{8,13}$/'],
            'password'     => 'required|string|min:6|confirmed',
        ], [
            'username.regex' => 'Username hanya boleh huruf, angka, dan underscore.',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'phone_number.regex' => 'Format nomor WhatsApp tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Validate reCAPTCHA
        if (!$this->validateRecaptcha($request->input('recaptcha_token'))) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi reCAPTCHA gagal.',
            ], 422);
        }

        // Check if phone number is already used
        if (User::where('phone_number', $request->phone_number)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp sudah digunakan oleh akun lain.',
            ], 409);
        }

        // Generate OTP and cache registration data
        $otp = random_int(1000, 9999);

        $cacheKey = 'register_otp:' . $request->phone_number;
        Cache::put($cacheKey, [
            'otp'          => $otp,
            'name'         => $request->name,
            'username'     => strtolower($request->username),
            'email'        => $request->email,
            'phone_number' => $request->phone_number,
            'password'     => $request->password,
        ], now()->addMinutes(5));

        // Send OTP via WhatsApp
        $notif = new NotificationService();
        $sent = $notif->sendOtp($request->phone_number, (string) $otp);

        return response()->json([
            'success' => $sent,
            'message' => $sent
                ? 'Kode OTP telah dikirim ke WhatsApp kamu.'
                : 'Gagal mengirim OTP. Coba lagi.',
            'requires_otp' => true,
            'otp' => app()->environment('local') ? $otp : null,
        ]);
    }

    public function verifyOtpAndRegister(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => ['required', 'regex:/^(62)[0-9]{8,13}$/'],
            'otp'          => 'required|digits:4',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $cacheKey = 'register_otp:' . $request->phone_number;
        $cached = Cache::get($cacheKey);

        if (!$cached) {
            return response()->json([
                'success' => false,
                'message' => 'OTP sudah kadaluarsa. Silakan daftar ulang.',
            ], 410);
        }

        if ((string) $cached['otp'] !== (string) $request->otp) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP salah.',
            ], 400);
        }

        // OTP valid — create user
        $user = User::create([
            'name'         => $cached['name'],
            'username'     => $cached['username'],
            'email'        => $cached['email'],
            'phone_number' => $cached['phone_number'],
            'password'     => Hash::make($cached['password']),
            'role'         => 'basic',
            'saldo'        => 0,
            'status'       => 'Active',
            'apikey'       => Str::uuid(),
        ]);

        // Clear OTP cache
        Cache::forget($cacheKey);

        // Log login
        $this->logUserLogin($request, $user);

        // Generate JWT
        $payload = [
            'id'            => $user->id,
            'email'         => $user->email,
            'name'          => $user->name,
            'username'      => $user->username,
            'role'          => $user->role,
            'saldo'         => $user->saldo,
            'points'        => (int) $user->points,
            'phone_number'  => $user->phone_number,
            'status'        => $user->status,
            'exp'           => now()->addDays(7)->timestamp,
        ];

        $token = JWT::encode($payload, config('nextauth.secret'), 'HS256');

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil!',
            'user' => [
                'id'            => $user->id,
                'email'         => $user->email,
                'name'          => $user->name,
                'username'      => $user->username,
                'role'          => $user->role,
                'saldo'         => $user->saldo,
                'points'        => (int) $user->points,
                'apikey'        => $user->apikey,
                'phone_number'  => $user->phone_number,
                'status'        => $user->status,
            ],
            'token' => $token,
        ]);
    }

    public function recaptchaConfig()
    {
        $activeSetting = Setting::getSetting('recaptcha.active', false);
        // Pastikan konversi string "false" / "0" menjadi boolean yang benar
        $active = filter_var($activeSetting, FILTER_VALIDATE_BOOLEAN);
        
        $siteKey = $active ? Setting::getSetting('recaptcha.site_key', '') : '';

        return response()->json([
            'success' => true,
            'active'  => $active,
            'site_key' => $siteKey,
        ]);
    }

    public function mutation(Request $request)
    {
        $user = $request->user();

        $query = SaldoLog::where('user_id', $user->id)
            ->latest('id')
            ->select(
                'id',
                'type',
                'amount',
                'amount_before',
                'amount_after',
                'description',
                'order_id',
                'created_at'
            );

        // 🔍 Filter pencarian (opsional)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('order_id', 'like', "%{$search}%");
            });
        }

        // 📅 Filter tanggal (opsional)
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $logs = $query->paginate(10);

        $formatted = $logs->map(function ($log) {
            return [
                'invoice_number' => $log->order_id ?? '-',
                'description' => $log->description,
                'amount' => $log->type === 'credit'
                    ? (float) $log->amount
                    : -(float) $log->amount,
                'before_balance' => (float) $log->amount_before,
                'after_balance' => (float) $log->amount_after,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $formatted,
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function getUser(Request $request)
    {
        $user = Auth::user() ?? User::where('apikey', $request->header('X-API-KEY'))->first();

        // 🚫 Jika user tidak ditemukan
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Silakan login terlebih dahulu.'
            ], 401);
        }

        if ($user->status !== 'Active') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif. Silakan hubungi admin untuk mengaktifkan kembali.'
            ], 403);
        }

        $response = [
            'success' => true,
            'name' => $user->name,
            'role' => $user->role,
            'saldo' => $user->saldo,
            'points' => (int) $user->points,
            'phone_number' => $user->phone_number,
            'status' => $user->status,
            'message' => "Halo {$user->name}! Selamat datang ",
        ];

        if (in_array($user->role, ['gold', 'platinum', 'reseller', 'seller'])) {
            $response['api_key'] = $user->apikey;
        }

        return response()
            ->json($response)
            ->header('Cache-Control', 'no-store');
    }

    public function logoutDevice(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $deviceId = $request->input('device_id');

        if (!$deviceId) {
            return response()->json([
                'success' => false,
                'message' => 'Device ID required'
            ], 400);
        }

        $deleted = UserLogin::where('user_id', $user->id)
            ->where('device_id', $deviceId)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Device logged out',
            'deleted' => $deleted
        ]);
    }

    private function logUserLogin(Request $request, User $user): void

    {
        UserLogin::where('user_id', $user->id)
            ->where('expired_at', '<', now())
            ->delete();

        try {
            $ipInfo = $request->input('ip_info', []);

            if (is_string($ipInfo)) {
                $decoded = json_decode($ipInfo, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $ipInfo = $decoded;
                }
            }

            $fingerprint = $ipInfo['fingerprint'] ?? [];

            $ip = null;

            // 1. PRIORITAS: dari frontend (Next.js client-info)
            if (!empty($ipInfo['ip']) && filter_var($ipInfo['ip'], FILTER_VALIDATE_IP)) {
                $ip = $ipInfo['ip'];
            }

            // 2. FALLBACK: dari header (kalau frontend gagal)
            if (!$ip) {
                $ip = $request->header('cf-connecting-ip')
                    ?? ($request->header('x-forwarded-for')
                        ? explode(',', $request->header('x-forwarded-for'))[0]
                        : null)
                    ?? $request->ip();
            }

            $userAgent = $request->input('user_agent')
                ?? $request->userAgent()
                ?? 'Unknown';

            $country = $ipInfo['country'] ?? 'Unknown';
            $city    = $ipInfo['city'] ?? 'Unknown';
            $region  = $ipInfo['region'] ?? null;
            $isp = $ipInfo['isp'] ?? 'Unknown';

            $agent = new Agent();
            $agent->setUserAgent($userAgent);

            $device  = $agent->device()   ?: 'Unknown Device';
            $browser = $agent->browser()  ?: 'Unknown Browser';
            $os      = $agent->platform() ?: 'Unknown OS';

            if ($device === 'Unknown Device' || str_contains(strtolower($device), 'generic')) {
                $device = $os !== 'Unknown OS' ? $os : 'Desktop';
            }

            // ✅ DEVICE ID (core session)
            $deviceId = $request->header('X-Device-Id');

            if (!$deviceId) {
                $deviceId = hash('sha256', $userAgent . $ip . ($fingerprint['platform'] ?? ''));
            }

            // 🔥 reset semua device jadi tidak aktif
            UserLogin::where('user_id', $user->id)
                ->where('device_id', '!=', $deviceId)
                ->update(['is_current_device' => false]);

            $deviceSignature = hash('sha256', json_encode([
                'ua' => $userAgent,
                'ip' => $ip,
                'platform' => $fingerprint['platform'] ?? null,
                'screen' => $fingerprint['screen'] ?? null,
            ]));

            // ✅ update atau create (biar tidak duplicate)
            UserLogin::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'device_id' => $deviceId,
                ],
                [
                    'ip_address'  => $ip,
                    'user_agent'  => $userAgent,
                    'country' => $country,
                    'city'    => $city,
                    'region'  => $region,
                    'isp'     => $isp,
                    'device'      => $device,
                    'browser'     => $browser,
                    'os'          => $os,
                    'is_current_device' => true,
                    'device_signature' => $deviceSignature,
                    'fingerprint' => json_encode($fingerprint),
                    'last_active' => now(),
                    'expired_at'  => now()->addDays(2),
                ]

            );
            $maxDevices = 5;

            $sessions = UserLogin::where('user_id', $user->id)
                ->orderByDesc('last_active')
                ->get();

            // kalau lebih dari limit → hapus yang paling lama
            if ($sessions->count() > $maxDevices) {
                $sessions
                    ->slice($maxDevices) // ambil sisanya
                    ->each(function ($session) {
                        $session->delete();
                    });
            }
        } catch (\Throwable $e) {
            Log::error('💥 Gagal menyimpan log user login:', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function accountAccess(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized'
            ], 401);
        }

        $sessions = UserLogin::where('user_id', $user->id)
            ->latest()
            ->get();

        return response()->json([
            'error' => false,
            'code' => 200,
            'message' => 'Success',
            'data' => $sessions
        ]);
    }

    private function generateUniqueUsername(string $email): string
    {
        $base = explode('@', $email)[0];
        $base = preg_replace('/[^a-zA-Z0-9_]/', '', $base);
        $base = strtolower($base);

        if (empty($base)) {
            $base = 'user';
        }

        $username = $base;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base . $counter;
            $counter++;
        }

        return $username;
    }

    private function validateRecaptcha(?string $token): bool
    {
        $active = Setting::getSetting('recaptcha.active', false);

        if (!$active) {
            return true; // reCAPTCHA disabled, always pass
        }

        if (empty($token)) {
            return false;
        }

        $secretKey = Setting::getSetting('recaptcha.secret_key', '');

        if (empty($secretKey)) {
            return true; // No secret key configured, skip validation
        }

        try {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secretKey,
                'response' => $token,
            ]);

            return $response->json('success', false);
        } catch (\Throwable $e) {
            Log::error('reCAPTCHA verification failed: ' . $e->getMessage());
            return false;
        }
    }
}
