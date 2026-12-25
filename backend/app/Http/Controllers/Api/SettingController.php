<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        $allowedKeys = [
            'general.title',
            'general.logo',
            'general.favicon',
            'seo.title',
            'seo_description_id',
            'seo_description_en',
            'seo_keywords_id',
            'seo_keywords_en',
            'seo.gtm_id',
            'seo.ga4_id',
            'seo.meta_pixel_id',
            'seo.gsc_verification',
            'sosmed.fb',
            'sosmed.ig',
            'sosmed.wa',
            'sosmed.email',
            'sosmed.x',
            'sosmed.yt',
            'sosmed.tt',
            'sosmed.operational_hours',
            'sosmed.address',
            'general.banner',
            'general.banner_game',
            'general.footer_banner',
            'general.background_title',
            'general.coin_image',
            'general.image_product',
            'general.image_flashsale',
            'general.image_popular',
            'general.ui_effect',
            'general.warna.1',
            'general.warna.2',
            'general.warna.3',
            'maintenance.isMaintenance',
            'maintenance.message',
            'theme.default',
            'general.background_body_image',
            'general.popular_title_id',
            'general.popular_title_en',
            'general.popular_subtitle_id',
            'general.popular_subtitle_en',
            'general.popular_icon',
            'general.popular_style',
            'general.game_list_style',
            'general.show_leaderboard',
            'general.show_last_transactions',
            'general.product_variant_style',
            'general.show_category_all',
            'general.show_stock_amount',
            'region.active_region',
            'region.data',
            'contact.main_icon',
            'contact.list',
            'social_proof.enabled',
            'social_proof.delay',
            'social_proof.limit',
            'social_proof.days_range',

            // ================================
            // THEME ROOT
            // ================================
            'theme.root.background',
            'theme.root.foreground',

            'theme.root.card',
            'theme.root.card_foreground',

            'theme.root.popover',
            'theme.root.popover_foreground',

            'theme.root.primary',
            'theme.root.primary_foreground',

            'theme.root.secondary',
            'theme.root.secondary_foreground',

            'theme.root.muted',
            'theme.root.muted_foreground',

            'theme.root.accent',
            'theme.root.accent_foreground',

            'theme.root.destructive',
            'theme.root.destructive_foreground',

            'theme.root.border',
            'theme.root.input',
            'theme.root.ring',

            'theme.root.radius',

            // ================================
            // THEME DARK
            // ================================
            'theme.dark.background',
            'theme.dark.foreground',

            'theme.dark.card',
            'theme.dark.card_foreground',

            'theme.dark.popover',
            'theme.dark.popover_foreground',

            'theme.dark.primary',
            'theme.dark.primary_foreground',

            'theme.dark.secondary',
            'theme.dark.secondary_foreground',

            'theme.dark.muted',
            'theme.dark.muted_foreground',

            'theme.dark.accent',
            'theme.dark.accent_foreground',

            'theme.dark.destructive',
            'theme.dark.destructive_foreground',

            'theme.dark.border',
            'theme.dark.input',
            'theme.dark.ring',

            // ================================
            // GRADIENT
            // ================================
            'theme.gradient.active',
            'theme.gradient.dir',

            'theme.gradient.from.color',
            'theme.gradient.from.stop',

            'theme.gradient.via.color',
            'theme.gradient.via.stop',

            'theme.gradient.to.color',
            'theme.gradient.to.stop',

        ];

        $filtered = $settings->only($allowedKeys)->toArray();

        foreach ($filtered as $key => $value) {
            if (is_string($value) && $this->isJson($value)) {
                $filtered[$key] = json_decode($value, true);
            }
        }

        // ================================
        //  🔗 Convert storage path → URL
        // ================================

        $imageKeys = [
            'general.logo',
            'general.favicon',
            'general.banner',
            'general.banner_game',
            'general.footer_banner',
            'general.background_title',
            'general.coin_image',
            'general.image_product',
            'general.image_flashsale',
            'general.image_popular',
            'general.popular_icon',
            'contact.main_icon',
            'general.background_body_image',
        ];

        foreach ($imageKeys as $imgKey) {
            if (isset($filtered[$imgKey]) && $filtered[$imgKey]) {
                $filtered[$imgKey] = asset('storage/' . $filtered[$imgKey]);
            }
        }

        // Perbaikan tipe style agar konsisten string
        foreach (
            [
                'general.popular_style',
                'general.game_list_style',
                'general.show_category_all',
                'general.ui_effect',
                'general.product_variant_style',
                'general.show_last_transactions',
                'general.show_leaderboard',
                'general.show_stock_amount',
                'social_proof.enabled',
                'social_proof.days_range',
            ] as $styleKey
        ) {
            if (isset($filtered[$styleKey])) {
                $filtered[$styleKey] = (string) $filtered[$styleKey];
            }
        }

        


        // ================================
        //  🌍 Region & Currency
        // ================================
        $activeRegion = $filtered['region.active_region'] ?? 'ID';
        $regionData = $filtered['region.data'] ?? [];

        if (is_string($regionData)) {
            $regionData = json_decode($regionData, true);
        }

        $activeRegionData = collect($regionData)->firstWhere('code', $activeRegion);

        $filtered['region'] = [
            'active'        => $activeRegion,
            'currency'      => $activeRegionData['currency'] ?? 'IDR',
            'exchange_rate' => (float) ($activeRegionData['exchange_rate'] ?? 1),
            'languages'     => $activeRegionData['language'] ?? ['id', 'en'],
        ];
        
        

        return response()->json([
            'success' => true,
            'data' => $filtered,
        ]);
    }

    private function isJson($string): bool
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
