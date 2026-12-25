<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductTokofransController;

class FetchProductTokofrans extends Command
{
    protected $signature = 'product:fetch-tokofrans
                            {mode=update : Pilih mode: update atau create}
                            {--brands= : Filter brand (pisahkan dengan koma)}';

    protected $description = 'Sinkronisasi produk Tokofrans (update harga atau create produk baru)';

    public function handle()
    {
        $mode = $this->argument('mode');
        $brandsOption = $this->option('brands');

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        $brands = $brandsOption ? explode(',', $brandsOption) : [];
        $updateOnly = $mode === 'update';

        $this->info(($updateOnly ? '🔄 Update' : '➕ Create') . ' produk Tokofrans...');

        $request = new Request([
            'update_only' => $updateOnly,
            'brands' => $brands,
        ]);

        $controller = new ProductTokofransController();
        $response = $controller->fetchProduct($request);
        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Berhasil.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
            if (isset($data['error'])) {
                $this->error('Detail error: ' . $data['error']);
            }
        }
    }
}
