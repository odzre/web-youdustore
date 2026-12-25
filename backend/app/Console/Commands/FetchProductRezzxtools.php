<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductRezzxtoolsController;

class FetchProductRezzxtools extends Command
{
    protected $signature = 'product:fetch-rezzxtools
                            {mode=update : Pilih mode: update atau create}';

    protected $description = 'Sinkronisasi produk (plan) RezzxTools dari akun seller';

    public function handle()
    {
        $mode = $this->argument('mode');

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return 1;
        }

        $this->info('🔄 Sinkronisasi produk RezzxTools (mode: ' . $mode . ')…');

        $request = Request::create('/rezzxtools/fetch', 'POST', [
            'mode' => $mode,
        ]);

        $controller = new ProductRezzxtoolsController();
        $response   = $controller->fetchProduct($request);
        $data       = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Sinkronisasi sukses.'));
            $this->line('📦 Created: ' . ($data['created'] ?? 0)
                . ' | 🔁 Updated: ' . ($data['updated'] ?? 0)
                . ' | ⏭️ Skipped: ' . ($data['skipped'] ?? 0));
            return 0;
        }

        $this->error('❌ ' . ($data['message'] ?? 'Sinkronisasi gagal.'));
        if (isset($data['error'])) {
            $this->error('Error detail: ' . $data['error']);
        }
        return 1;
    }
}
