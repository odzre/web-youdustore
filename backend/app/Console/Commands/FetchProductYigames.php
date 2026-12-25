<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductYigamesController;

class FetchProductYigames extends Command
{
    
    protected $signature = 'product:fetch-yigames
                            {mode=update : Pilih mode: update atau create}
                            {--brands= : Filter brand, pisahkan dengan koma}
                            {--sandbox=false : Jalankan dalam mode sandbox (true/false)}';

    protected $description = 'Fetch produk dari YIGames (update-only atau create-only, dengan filter brand opsional)';

    public function handle()
    {
        $mode = $this->argument('mode');
        $brandsOption = $this->option('brands');
        $sandbox = filter_var($this->option('sandbox'), FILTER_VALIDATE_BOOLEAN);

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        $brands = $brandsOption ? explode(',', $brandsOption) : [];
        $updateOnly = $mode === 'update';

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . ' YIGames products…');
        if ($sandbox) $this->info('🧪 Mode Sandbox aktif — tidak akan mengurangi saldo.');

       
        $request = Request::create('/fetch-product/yigames', 'POST', [
            'update_only' => $updateOnly,
            'brands' => $brands,
            'sandbox' => $sandbox,
        ]);

        
        $controller = new ProductYigamesController();
        $response = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Sukses.'));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Gagal.'));
            if (isset($data['error'])) {
                $this->error('Detail error: ' . $data['error']);
            }
        }
    }
}
