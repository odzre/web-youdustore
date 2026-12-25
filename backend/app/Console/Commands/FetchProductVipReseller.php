<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductVipResellerController;

class FetchProductVipReseller extends Command
{
    /**
     * The name and signature of the 
     *
     * @var string
     */
    protected $signature = 'product:fetch-vipreseller 
                            {mode=update : Pilih mode: update atau create}
                            {--brands= : Brand yang dipilih, pisahkan dengan koma (opsional)}
                            {--source=game : Sumber produk, game atau prepaid}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch product VIP Reseller (update-only atau create-only, dapat difilter berdasarkan brand dan source)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $mode         = $this->argument('mode');
        $brandsOption = $this->option('brands');
        $source       = $this->option('source') ?? 'game';

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        if (!in_array($source, ['game', 'prepaid'])) {
            $this->error('❌ Source tidak valid. Gunakan: game atau prepaid');
            return;
        }

        $updateOnly = $mode === 'update';
        $brands     = $brandsOption ? explode(',', $brandsOption) : [];

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . " product data from VIP ($source)…");

        // Buat request palsu untuk controller
        $request = Request::create('/fetch-vipreseller', 'POST', [
            'update_only' => $updateOnly,
            'brands'      => $brands,
            'source'      => $source,
        ]);

        $controller = new ProductVipResellerController();
        $response   = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Operation sukses.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Operation gagal.'));
            if (isset($data['error'])) {
                $this->error($data['error']);
            }
        }
    }
}
