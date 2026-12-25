<?php

namespace App\Imports;

use App\Models\Game;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class GameImport implements ToModel, WithHeadingRow
{
    public int $imported = 0;
    public int $skipped = 0;
    public array $errors = [];

    public function model(array $row)
    {
        try {
            // Skip jika game dengan brand yang sama sudah ada
            $brand = trim($row['brand'] ?? '');
            if (empty($brand)) {
                $this->skipped++;
                return null;
            }

            if (Game::where('brand', $brand)->exists()) {
                $this->skipped++;
                return null;
            }

            $game = new Game([
                'image'                => $this->processImage($row['image'] ?? null, 'game/image'),
                'banner'               => $this->processImage($row['banner'] ?? null, 'game/banner'),
                'logo'                 => $this->processImage($row['logo'] ?? null, 'game/logo'),
                'character'            => $this->processImage($row['character'] ?? null, 'game/character'),
                'title'                => $row['title'] ?? '',
                'developers'           => $row['developers'] ?? '',
                'brand'                => $brand,
                'vendors'              => $this->parseArrayField($row['vendors'] ?? null),
                'brands'               => $this->parseArrayField($row['brands'] ?? null),
                'types'                => $this->parseArrayField($row['types'] ?? null),
                'category_id'          => $row['category_id'] ?? null,
                'slug'                 => $row['slug'] ?? Str::slug($row['title'] ?? ''),
                'description'          => $row['description'] ?? '',
                'status'               => $row['status'] ?? 1,
                'populer'              => $row['populer'] ?? 0,
                'sort'                 => $row['sort'] ?? 0,
                'allow_multi_quantity'  => $row['allow_multi_quantity'] ?? true,
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            $this->imported++;
            return $game;

        } catch (\Exception $e) {
            $title = $row['title'] ?? 'unknown';
            $this->errors[] = "Baris '{$title}': " . $e->getMessage();
            Log::warning("GameImport error pada '{$title}': " . $e->getMessage());
            $this->skipped++;
            return null;
        }
    }

    /**
     * Download image dari URL dan simpan ke storage.
     * Jika kosong/null, return null (game tanpa gambar tetap dibuat).
     */
    /**
     * Download image from URL and store to storage.
     * If value is empty/null, return empty string so DB column receives ''.
     */
    private function processImage($value, string $directory): string
    {
        // Empty or null → empty string
        if ($value === null || trim((string) $value) === '') {
            return '';
        }

        $value = trim((string) $value);

        // If not a URL (already a storage path), return as‑is
        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        try {
            $response = Http::timeout(30)->get($value);

            if (!$response->successful()) {
                Log::warning("GameImport: Gagal download image (HTTP {$response->status()}): {$value}");
                return '';
            }

            // Determine extension
            $extension = pathinfo(parse_url($value, PHP_URL_PATH), PATHINFO_EXTENSION);
            if (empty($extension) || !in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                $extension = 'jpg';
            }

            $filename = Str::ulid() . '.' . $extension;
            $path = $directory . '/' . $filename;

            Storage::disk('public')->put($path, $response->body());

            return $path;
        } catch (\Exception $e) {
            Log::warning("GameImport: Gagal download image dari {$value}: " . $e->getMessage());
            return '';
        }
    }

    /**
     * Parse field comma-separated menjadi array.
     * Contoh: "digiflazz, vip_reseller" → ["digiflazz", "vip_reseller"]
     */
    private function parseArrayField($value): ?array
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $items = array_map('trim', explode(',', (string) $value));
        $items = array_filter($items, fn($item) => $item !== '');

        return !empty($items) ? array_values($items) : null;
    }
}
