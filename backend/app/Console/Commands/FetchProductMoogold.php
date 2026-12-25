<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductMoogoldController;

class FetchProductMoogold extends Command
{
    protected $signature = 'product:fetch-moogold
                            {mode=update : update atau create}
                            {--category_id=50 : ID kategori MooGold}
                            {--product_id= : ID produk, pisahkan dengan koma}';

    protected $description = 'Fetch product MooGold (update, create, fast filtered fetch)';

    public function handle()
    {
        $mode       = $this->argument('mode');
        $categoryId = $this->option('category_id');
        $productOpt = $this->option('product_id');

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid (update | create)');
            return;
        }

        $updateOnly = $mode === 'update';

        // convert input product_id menjadi array
        $productIds = [];
        if ($productOpt) {
            $productIds = explode(',', $productOpt);
        }

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . " MooGold products…");
        $this->line("Category: {$categoryId}" . ($productOpt ? " | Product IDs: {$productOpt}" : ""));

        // penting: product_id HARUS array
        $request = Request::create('/fetch-moogold', 'POST', [
            'update_only' => $updateOnly,
            'category_id' => $categoryId,
            'product_id'  => $productIds,  // <— FIXED
        ]);

        $controller = new ProductMoogoldController();
        $response   = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if (($data['status'] ?? false) === true) {
            $this->info('✅ ' . ($data['message'] ?? 'Sukses.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
            if (isset($data['error'])) {
                $this->error($data['error']);
            }
        }
    }
}
