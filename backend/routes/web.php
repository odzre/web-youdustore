<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Api\LeaderboardController;
use App\Http\Controllers\ProductVipResellerController;
use App\Http\Controllers\ProductDigiflazzController;
use App\Http\Controllers\ProductMoogoldController;
use App\Http\Controllers\ProductYigamesController;
use App\Http\Controllers\ProductUniPlayController;
use App\Http\Controllers\ProductExcellStoreController;
use App\Http\Controllers\ProductTokovoucherController;
use App\Http\Controllers\ProductTokofransController;
use App\Http\Controllers\ProductGamezoneController;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\ClientInfoController;
use App\Http\Controllers\ResellerGoogleController;


Route::get('/transactions/leaderboard', [LeaderboardController::class, 'index']);

// Login Google (OAuth redirect) untuk panel reseller
Route::prefix('reseller/auth/google')->group(function () {
    Route::get('/redirect', [ResellerGoogleController::class, 'redirect'])->name('reseller.google.redirect');
    Route::get('/callback', [ResellerGoogleController::class, 'callback'])->name('reseller.google.callback');
});

Route::get('/debug/ip', function (Request $request) {
    return response()->json([
        'laravel_ip'      => $request->ip(),
        'cf_connecting_ip' => $request->header('CF-Connecting-IP'),
        'cf_country'      => $request->header('CF-IPCountry'),
        'user_agent'      => $request->userAgent(),
        'headers'         => $request->headers->all(),
    ]);
});

Route::get('/client-info', [ClientInfoController::class, 'index']);

Route::prefix('tokovoucher')->group(function () {
    Route::get('/categories', [ProductTokovoucherController::class, 'getCategories'])->name('tokovoucher.categories');
    Route::get('/operators', [ProductTokovoucherController::class, 'getOperators'])->name('tokovoucher.operators');
    Route::get('/jenis', [ProductTokovoucherController::class, 'getJenis'])->name('tokovoucher.jenis');
    Route::get('/fetch', [ProductTokovoucherController::class, 'fetchProduct'])->name('tokovoucher.fetch');
});


Route::get('/moogold/categories', [ProductMoogoldController::class, 'getAvailableCategories'])
    ->name('moogold.categories');

Route::get('/yigames/brands', [ProductYigamesController::class, 'getAvailableBrands'])
    ->name('yigames.brands');

Route::get('/moogold/products', [ProductMoogoldController::class, 'getProductsByCategory'])
    ->name('moogold.products.byCategory');

Route::get('/digiflazz/brands', [ProductDigiflazzController::class, 'getAvailableBrands'])
    ->name('digiflazz.brands');

Route::post('/digiflazz/fetch', [ProductDigiflazzController::class, 'fetchProduct'])
    ->name('digiflazz.fetch');

Route::get('/vipreseller/brands', [ProductVipResellerController::class, 'getAvailableBrands'])
    ->name('vipreseller.brands');

Route::get('/vipreseller/prepaid-brands', [ProductVipResellerController::class, 'getAvailablePrepaidBrands'])
    ->name('vipreseller.prepaid.brands');

Route::post('/fetch-product/bostgame', [\App\Http\Controllers\ProductBostGameController::class, 'fetchProduct'])
    ->name('bostgame.fetch-products');

Route::get('/bostgame/brands', [\App\Http\Controllers\ProductBostGameController::class, 'getAvailableBrands'])
    ->name('bostgame.brands');


Route::get('/excellstore/brands', [\App\Http\Controllers\ProductExcellStoreController::class, 'getAvailableBrands'])
    ->name('excellstore.brands');

Route::post('/fetch-product/excellstore', [\App\Http\Controllers\ProductExcellStoreController::class, 'fetchProduct'])
    ->name('excellstore.fetch-products');

Route::get('/tokofrans/brands', [ProductTokofransController::class, 'getAvailableBrands'])
    ->name('tokofrans.brands');

Route::post('/fetch-product/tokofrans', [ProductTokofransController::class, 'fetchProduct'])
    ->name('tokofrans.fetch-products');

Route::get('/uniplay/fetch', [ProductUniPlayController::class, 'fetchProduct'])->name('uniplay.fetch');
Route::get('/uniplay/dtu/list', [ProductUniPlayController::class, 'getDtuEntitas'])
    ->name('uniplay.dtu.list');

Route::get('/uniplay/voucher/list', [ProductUniPlayController::class, 'getVoucherEntitas'])
    ->name('uniplay.voucher.list');

// Gamezone
Route::get('/gamezone/kategori', [ProductGamezoneController::class, 'getAvailableKategori'])
    ->name('gamezone.kategori');

Route::post('/fetch-product/gamezone', [ProductGamezoneController::class, 'fetchProduct'])
    ->name('gamezone.fetch-products');

// RezzxTools
Route::post('/fetch-product/rezzxtools', [\App\Http\Controllers\ProductRezzxtoolsController::class, 'fetchProduct'])
    ->name('rezzxtools.fetch-products');

// VipBestMods
Route::post('/fetch-product/vipbestmods', [\App\Http\Controllers\ProductVipbestmodsController::class, 'fetchProduct'])
    ->name('vipbestmods.fetch-products');

// Fluorite
Route::post('/fetch-product/fluorite', [\App\Http\Controllers\ProductFluoriteController::class, 'fetchProduct'])
    ->name('fluorite.fetch-products');
