<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Http\Controllers\ProductTokovoucherController;

class FetchProductTokovoucher extends Command
{
    protected $signature = 'product:fetch-tokovoucher
                            {mode=update : Pilih mode: update atau create}
                            {--operator_id= : ID operator Tokovoucher (opsional)}
                            {--jenis_id= : ID jenis Tokovoucher (wajib)}';

    protected $description = 'Sinkronisasi produk Tokovoucher (update-only atau create-only, bisa difilter berdasarkan operator atau jenis)';

    public function handle()
    {
        $mode       = $this->argument('mode');
        $operatorId = $this->option('operator_id');
        $jenisId    = $this->option('jenis_id');

        if (!in_array($mode, ['update', 'create'])) {
            $this->error('❌ Mode tidak valid. Gunakan: update atau create');
            return;
        }

        if (!$jenisId) {
            $this->error('❌ jenis_id wajib diisi.');
            return;
        }

        $updateOnly = $mode === 'update';

        $this->info(($updateOnly ? '🔄 Updating' : '➕ Creating') . " produk Tokovoucher…");
        $this->line("➡️ Operator ID: " . ($operatorId ?: '-'));
        $this->line("➡️ Jenis ID: " . $jenisId);

        // Buat request internal untuk memanfaatkan logic yang sudah ada di controller
        $request = Request::create('/tokovoucher/fetch', 'GET', [
            'operator_id' => $operatorId,
            'jenis_id'    => $jenisId,
            'update_only' => $updateOnly,
        ]);

        $controller = new ProductTokovoucherController();
        $response   = $controller->fetchProduct($request);

        $data = $response->getData(true);

        if ($data['status'] ?? false) {
            $this->info('✅ ' . ($data['message'] ?? 'Sinkronisasi sukses.'));
            $this->line("📦 Created: " . ($data['created'] ?? 0) . " | 🔁 Updated: " . ($data['updated'] ?? 0));
        } else {
            $this->error('❌ ' . ($data['message'] ?? 'Sinkronisasi gagal.'));
            if (isset($data['error'])) {
                $this->error('Error detail: ' . $data['error']);
            }
        }

        $this->newLine();
    }
}
