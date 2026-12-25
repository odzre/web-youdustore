<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SliderController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\PromoController;
use App\Http\Controllers\Api\PopUpPromoController;
use App\Http\Controllers\Api\PriceListController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\DigiflazzWebhookController;
use App\Http\Controllers\TripayCallbackController;
use App\Http\Controllers\PaydisiniCallbackController;
use App\Http\Controllers\DuitkuCallbackController;
use App\Http\Controllers\TokopayCallbackController;
use App\Http\Controllers\Api\RestapiController;
use App\Http\Controllers\VipResellerCallbackController;
use App\Http\Controllers\Api\LeaderboardController;
use App\Http\Controllers\MobileGameStoreCallbackController;
use App\Http\Controllers\MoogoldCallbackController;
use App\Http\Controllers\BostGameCallbackController;
use App\Http\Controllers\NvdstoreCallbackController;
use App\Http\Controllers\ProductNvdstoreController;
use App\Http\Controllers\Api\VoucherController;
use App\Http\Controllers\Api\ApiCheckController;
use App\Http\Controllers\ExcellStoreCallbackController;
use App\Http\Controllers\TokovoucherCallbackController;
use App\Http\Controllers\Api\V1\AccountPreValidateController;
use App\Http\Controllers\ProductTokofransController;
use App\Http\Controllers\TokofransCallbackController;
use App\Http\Middleware\JwtMiddleware;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Api\DigiflazzSellerController;
use App\Http\Middleware\JwtVoucherMiddleware;
use App\Http\Controllers\YigamesCallbackController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\DepositController;
use App\Http\Controllers\Api\ClientInfoController;
use Illuminate\Support\Facades\Broadcast;
use App\Http\Controllers\IpaymuCallbackController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\V1\AccountPreValidateV2Controller;
use App\Http\Controllers\GamezoneCallbackController;
use App\Http\Controllers\Api\PointController;
use App\Http\Controllers\ProductGamezoneController;
use App\Http\Controllers\OdzreCallbackController;
use App\Http\Controllers\MytopupkuCallbackController;
use App\Http\Controllers\ProductMytopupkuController;
use App\Http\Controllers\PayinCallbackController;
use App\Http\Controllers\GenspayCallbackController;
use App\Http\Controllers\OdzrePayCallbackController;


Route::get('/prevalidate/games', [AccountPreValidateV2Controller::class, 'gameList'])
    ->withoutMiddleware([\App\Http\Middleware\ApiKeyMiddleware::class]);
Route::get('/prevalidate/zones', [AccountPreValidateV2Controller::class, 'getZones'])
    ->withoutMiddleware([\App\Http\Middleware\ApiKeyMiddleware::class]);

Route::post('/prevalidate', [AccountPreValidateV2Controller::class, 'handle']);



Route::post('/auth/google', [AuthController::class, 'googleAuth']);
Route::middleware([JwtMiddleware::class])->get('/auth/user', [AuthController::class, 'getUser']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtpAndRegister']);
Route::get('/auth/recaptcha-config', [AuthController::class, 'recaptchaConfig']);

Route::middleware([JwtMiddleware::class])->group(function () {
    Route::get('/account-access', [AuthController::class, 'accountAccess']);
    Route::post('/logout-device', [AuthController::class, 'logoutDevice']);
});

Route::get('/settings', [SettingController::class, 'index']);
Route::get('/sliders', [SliderController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/games', [GameController::class, 'index']);
Route::get('/search-games', [GameController::class, 'search']);
Route::get('/games/{slug}', [OrderController::class, 'index']);
Route::get('/promo', [PromoController::class, 'index']);
Route::get('/popup-promo', [PopUpPromoController::class, 'index']);
Route::get('/price-list', [PriceListController::class, 'index']);
Route::get('/transactions/leaderboard', [LeaderboardController::class, 'index']);
Route::get('/check-game', [ApiCheckController::class, 'handleCheck']);
Route::get('/reviews', [ReviewController::class, 'index']);
Route::post('/reviews', [ReviewController::class, 'store']);
Route::get('/reviews/overview', [ReviewController::class, 'overview']);
Route::get('/reviews/latest', [ReviewController::class, 'latest']);
Route::get('/reviews/paginated', [ReviewController::class, 'paginated']);
Route::get('/client-info', [ClientInfoController::class, 'index']);

Route::get('/payment-methods', [PaymentMethodController::class, 'index'])
    ->middleware(\App\Http\Middleware\ApiKeyMiddleware::class);

Route::get('/check-pln/{customer_no}', [ApiCheckController::class, 'checkPln'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
        \App\Http\Middleware\JwtMiddleware::class,
    ]);

Route::match(['GET', 'POST'], '/account/pre-validate', [AccountPreValidateController::class, 'handle'])
    ->middleware(\App\Http\Middleware\ApiKeyMiddleware::class);

Route::get(
    '/realtime-floating',
    [InvoiceController::class, 'realtimeFloating']
);


Route::post('/voucher/check', [VoucherController::class, 'check']);

Route::get('/voucher/list', [VoucherController::class, 'list']);


Route::middleware([JwtMiddleware::class])->group(function () {
    Route::post('/orders', [OrderController::class, 'store'])->middleware(\App\Http\Middleware\EnsureAccountActive::class);
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transaction-summary', [TransactionController::class, 'transactionSummary']);
    Route::get('/mutation', [AuthController::class, 'mutation']);
});

Route::middleware([JwtMiddleware::class])->group(function () {
    Route::get('/deposit', [DepositController::class, 'index']);
    Route::post('/deposit', [DepositController::class, 'store'])->middleware(\App\Http\Middleware\EnsureAccountActive::class);
    Route::get('/deposit/{invoice}', [DepositController::class, 'show']);
    Route::post('/deposit/{invoice}/cancel', [DepositController::class, 'cancel']);
});

Route::middleware([JwtMiddleware::class])->group(function () {
    Route::post('/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('/auth/update-profile', [AuthController::class, 'updateProfile']);
});

Route::middleware([JwtMiddleware::class])->group(function () {
    Route::get('/points', [PointController::class, 'index']);
    Route::get('/points/balance', [PointController::class, 'balance']);
    Route::post('/points/redeem', [PointController::class, 'redeem']);
});


Route::get('/orders/{orderId}', [OrderController::class, 'show']);
Route::get('/invoices/search', [InvoiceController::class, 'search']);
Route::get('/invoices/search-by-whatsapp', [InvoiceController::class, 'searchByWhatsapp']);
Route::get('/realtime-transaction', [InvoiceController::class, 'realtimeTransaction']);
Route::get('/social-proof', [InvoiceController::class, 'socialProof']);

Route::post('/tripay/callback', [TripayCallbackController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/paydisini/callback', [PaydisiniCallbackController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/duitku/callback', [DuitkuCallbackController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/ipaymu/callback', [IpaymuCallbackController::class, 'handle'])
    ->name('callback.ipaymu')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/digiflazz/webhook', [DigiflazzWebhookController::class, 'handleWebhook'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/gamezone/callback', [GamezoneCallbackController::class, 'handle'])
    ->name('callback.gamezone')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/butterflyshop/callback', [\App\Http\Controllers\Api\ButterflyshopCallbackController::class, 'handle'])
    ->name('callback.butterflyshop')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::get('/gamezone/check-status/{orderId}', [GamezoneCallbackController::class, 'checkStatus'])
    ->middleware(\App\Http\Middleware\ApiKeyMiddleware::class);

Route::post('/odzre/callback', [OdzreCallbackController::class, 'handle'])
    ->name('callback.odzre')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::get('/odzre/ping', function () {
    return response()->json([
        'success'     => true,
        'message'     => 'Odzre callback endpoint aktif',
        'webhook_url' => url('/api/odzre/callback'),
        'server_time' => now()->toIso8601String(),
    ]);
})->withoutMiddleware([\App\Http\Middleware\ApiKeyMiddleware::class]);


Route::post('/tokopay/callback', [TokopayCallbackController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/payin/callback', [PayinCallbackController::class, 'handle'])
    ->name('callback.payin')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/genspay/callback', [GenspayCallbackController::class, 'handle'])
    ->name('callback.genspay')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/odzrepay/callback', [OdzrePayCallbackController::class, 'handle'])
    ->name('callback.odzrepay')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/transaction/digiflazz-seller/prabayar', [DigiflazzSellerController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);


Route::post('/vipreseller/callback', [VipResellerCallbackController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/tokofrans/callback', [TokofransCallbackController::class, 'callback'])
    ->name('callback.tokofrans')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/yigames/callback', [YigamesCallbackController::class, 'handle'])
    ->name('callback.yigames')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/nvdstore/callback', [NvdstoreCallbackController::class, 'handle'])
    ->name('callback.nvdstore')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);


Route::post('/moogold/callback', [MoogoldCallbackController::class, 'handle'])
    ->name('callback.moogold')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/bostgame/callback', [BostGameCallbackController::class, 'handle'])
    ->name('callback.bostgame')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/mytopupku/callback', [MytopupkuCallbackController::class, 'handle'])
    ->name('callback.mytopupku')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/excellstore/callback', [ExcellStoreCallbackController::class, 'callback'])
    ->name('callback.excellstore')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::post('/tokovoucher/callback', [TokovoucherCallbackController::class, 'handle'])
    ->name('callback.tokovoucher')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \App\Http\Middleware\ApiKeyMiddleware::class,
    ]);

Route::middleware([\App\Http\Middleware\JwtMiddleware::class])->group(function () {
    Route::get('/nvdstore/products', [ProductNvdstoreController::class, 'fetchProduct']);
    Route::get('/nvdstore/brands', [ProductNvdstoreController::class, 'getAvailableBrands']);
});

Route::middleware([\App\Http\Middleware\JwtMiddleware::class])->group(function () {
    Route::get('/mytopupku/products', [ProductMytopupkuController::class, 'fetchProduct']);
    Route::get('/mytopupku/brands', [ProductMytopupkuController::class, 'getAvailableBrands']);
});


Route::get('/blogs', [BlogController::class, 'index'])
    ->middleware(\App\Http\Middleware\ApiKeyMiddleware::class);

Route::get('/blogs/{slug}', [BlogController::class, 'show'])
    ->middleware(\App\Http\Middleware\ApiKeyMiddleware::class);


Route::prefix('v2')
    ->middleware(['throttle:60,1']) // hanya limit rate, tanpa ApiKeyMiddleware
    ->group(function () {
        Route::get('/check-balance', [RestapiController::class, 'checkBalance']);
        Route::get('/category',      [RestapiController::class, 'category']);
        Route::get('/product',       [RestapiController::class, 'product']);
        Route::post('/order',        [RestapiController::class, 'order']);
        Route::post('/check-status', [RestapiController::class, 'checkStatus']);
        Route::post('/callback',     [RestapiController::class, 'callbackReceiver']);
        Route::get('/deposit-methods', [RestapiController::class, 'depositMethods']);
        Route::post('/deposit',        [RestapiController::class, 'deposit']);
        Route::post('/add-balance', [RestapiController::class, 'addBalance']);
    });


Broadcast::routes([
    'middleware' => ['api', JwtMiddleware::class],
]);
