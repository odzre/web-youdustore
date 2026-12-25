<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];
    public $timestamps = true;

    /**
     * Ambil value + auto normalize tipe data
     */
    public function getValueAttribute($value)
    {
        $decoded = json_decode($value, true);

        // Kalau JSON valid
        if (json_last_error() === JSON_ERROR_NONE) {

            // Jika numeric string → cast ke int atau float
            if (is_string($decoded) && is_numeric($decoded)) {
                return str_contains($decoded, '.') ? (float) $decoded : (int) $decoded;
            }

            return $decoded;
        }

        // fallback kalau bukan JSON
        if (is_string($value) && is_numeric($value)) {
            return str_contains($value, '.') ? (float) $value : (int) $value;
        }

        return $value;
    }

    /**
     * Helper ambil setting
     */
    public static function getSetting(string $key, mixed $default = null): mixed
    {
        $setting = self::where('key', $key)->first();

        return $setting?->value ?? $default;
    }
}
