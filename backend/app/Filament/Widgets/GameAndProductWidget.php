<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\Game;
use App\Models\User;
use App\Services\YigamesService;
use App\Services\VipResellerService;
use App\Services\MoogoldService;
use App\Services\DigiflazzService;
use App\Services\BostGameService;
use App\Services\ExcellStoreService;
use App\Services\TokovoucherService;
use App\Services\TokofransService;
use App\Services\UniPlayService;
use App\Services\NvdStoreService;
use App\Services\GamezoneService;
use App\Services\MytopupkuService;
use App\Services\RezzxtoolsService;
use App\Services\VipBestmodsService;
use App\Services\FluoriteService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;

class GameAndProductWidget extends BaseWidget
{

    public static ?int $sort = 1;
    public function getColumnSpan(): int|string|array
    {
        return 'full';
    }
    protected function getCards(): array
    {
        $cards = [];


        $saldoDigi      = config('services.providers.digiflazz')   ? (new DigiflazzService())->getBalance()   : null;
        $saldoVip       = config('services.providers.vipreseller') ? (new VipResellerService())->getBalance() : null;
        $saldoMoogold   = config('services.providers.moogold')     ? (new MoogoldService())->getBalance()     : null;
        $saldoYigames   = config('services.providers.yigames')     ? (new YigamesService())->getBalance()     : null;
        $saldoBostgame  = config('services.providers.bostgame')    ? (new BostGameService())->getBalance()    : null;
        $saldoExcell    = config('services.providers.excellstore') ? (new ExcellStoreService())->getBalance() : null;
        $saldoTokovoucher = config('services.providers.tokovoucher') ? (new TokovoucherService())->getBalance() : null;
        $saldoTokofrans   = config('services.providers.tokofrans')   ? (new TokofransService())->getBalance()   : null;
        $saldoUniPlay   = config('services.providers.uniplay') ? (new UniPlayService())->getBalance() : null;
        $saldoNvdstore = config('services.providers.nvdstore')
            ? (new NvdStoreService())->getBalance()
            : null;
        $saldoGamezone  = config('services.providers.gamezone')  ? (new GamezoneService())->getBalance()  : null;
        $saldoMytopupku = config('services.providers.mytopupku') ? (new MytopupkuService())->getBalance() : null;
        $saldoRezzx     = config('services.providers.rezzxtools') ? (new RezzxtoolsService())->getBalance() : null;
        $saldoVbm       = config('services.providers.vipbestmods') ? (new VipBestmodsService())->getBalance() : null;
        $saldoFluorite  = config('services.providers.fluorite') ? (new FluoriteService())->getBalance() : null;
        $totalProducts     = Product::count();
        $inactiveProducts  = Product::where('status', 0)->count();
        $totalGames        = Game::count();

        // ✅ Digiflazz
        if ($saldoDigi !== null) {
            $isError = str_starts_with($saldoDigi, '❌') || str_starts_with($saldoDigi, '⚠️');
            $cards[] = Card::make('Saldo Digiflazz', $saldoDigi)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun Digiflazz')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ VipReseller
        if ($saldoVip !== null) {
            $isError = str_starts_with($saldoVip, '❌') || str_starts_with($saldoVip, '⚠️');
            $cards[] = Card::make('Saldo VipReseller', $saldoVip)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun VipReseller')
                ->color($isError ? 'danger' : 'warning');
        }


        // ✅ UniPlay
        if ($saldoUniPlay !== null) {
            $isError = str_starts_with($saldoUniPlay, '❌') || str_starts_with($saldoUniPlay, '⚠️');
            $cards[] = Card::make('Saldo UniPlay', $saldoUniPlay)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun UniPlay (UniPlay Point)')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ NVDSTORE
        if ($saldoNvdstore !== null) {
            $isError = str_starts_with($saldoNvdstore, '❌')
                || str_starts_with($saldoNvdstore, '⚠️');

            $cards[] = Card::make('Saldo NVDSTORE', $saldoNvdstore)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun NVDSTORE')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ MooGold
        if ($saldoMoogold !== null) {
            $isError = str_starts_with($saldoMoogold, '❌') || str_starts_with($saldoMoogold, '⚠️');
            $cards[] = Card::make('Saldo MooGold', $saldoMoogold)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun MooGold (USD → IDR)')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ YIGames
        if ($saldoYigames !== null) {
            $isError = str_starts_with($saldoYigames, '❌') || str_starts_with($saldoYigames, '⚠️');
            $cards[] = Card::make('Saldo YIGames', $saldoYigames)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun YIGames')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ BostGame
        if ($saldoBostgame !== null) {
            $isError = str_starts_with($saldoBostgame, '❌') || str_starts_with($saldoBostgame, '⚠️');
            $cards[] = Card::make('Saldo BostGame', $saldoBostgame)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun BostGame')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ ExcellStore
        if ($saldoExcell !== null) {
            $isError = str_starts_with($saldoExcell, '❌') || str_starts_with($saldoExcell, '⚠️');
            $cards[] = Card::make('Saldo ExcellStore', $saldoExcell)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun ExcellStore')
                ->color($isError ? 'danger' : 'warning');
        }


        // ✅ Tokovoucher
        if ($saldoTokovoucher !== null) {
            $isError = str_starts_with($saldoTokovoucher, '❌') || str_starts_with($saldoTokovoucher, '⚠️');
            $cards[] = Card::make('Saldo Tokovoucher', $saldoTokovoucher)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun Tokovoucher')
                ->color($isError ? 'danger' : 'warning');
        }

        if ($saldoTokofrans !== null) {
            $isError = str_starts_with($saldoTokofrans, '❌') || str_starts_with($saldoTokofrans, '⚠️');

            $cards[] = Card::make('Saldo Tokofrans', $saldoTokofrans)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun Tokofrans')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ GamezoneShop
        if ($saldoGamezone !== null) {
            $isError = str_starts_with($saldoGamezone, '❌') || str_starts_with($saldoGamezone, '⚠️');
            $cards[] = Card::make('Saldo GamezoneShop', $saldoGamezone)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun GamezoneShop.id')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ MYTOPUPKU
        if ($saldoMytopupku !== null) {
            $isError = str_starts_with($saldoMytopupku, '❌') || str_starts_with($saldoMytopupku, '⚠️');
            $cards[] = Card::make('Saldo MYTOPUPKU', $saldoMytopupku)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun MYTOPUPKU')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ RezzxTools
        if ($saldoRezzx !== null) {
            $isError = str_starts_with($saldoRezzx, '❌') || str_starts_with($saldoRezzx, '⚠️');
            $cards[] = Card::make('Saldo RezzxTools', $saldoRezzx)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun RezzxTools (USD)')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ VipBestMods
        if ($saldoVbm !== null) {
            $isError = str_starts_with($saldoVbm, '❌') || str_starts_with($saldoVbm, '⚠️');
            $cards[] = Card::make('Saldo VipBestMods', $saldoVbm)
                ->icon('heroicon-o-wallet')
                ->description('Saldo akun VipBestMods')
                ->color($isError ? 'danger' : 'warning');
        }

        // ✅ Fluorite
        if ($saldoFluorite !== null) {
            $isError = str_starts_with($saldoFluorite, '❌') || str_starts_with($saldoFluorite, '⚠️');
            $cards[] = Card::make('Kredit Fluorite', $saldoFluorite)
                ->icon('heroicon-o-wallet')
                ->description('Saldo kredit akun Fluorite')
                ->color($isError ? 'danger' : 'warning');
        }


        // 📊 Statistik Produk & Game
        $cards[] = Card::make('Total Products', $totalProducts)
            ->icon('heroicon-o-document-text')
            ->description("Tersedia $totalProducts produk ($inactiveProducts nonaktif)")
            ->color('primary');

        $cards[] = Card::make('Total Games', $totalGames)
            ->icon('heroicon-o-cube')
            ->description('Total game yang tersedia')
            ->color('success');

        $totalSaldoUser = User::sum('saldo');

        $cards[] = Card::make('Total Saldo Semua User', 'Rp ' . number_format($totalSaldoUser, 0, ',', '.'))
            ->icon('heroicon-o-banknotes')
            ->description('Akumulasi saldo dari semua pengguna')
            ->color('primary');

        return $cards;
    }

    protected function getColumns(): int
    {
        return 3;
    }
}
