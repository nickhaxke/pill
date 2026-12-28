<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class CompanyProfileService
{
    public const BRAND_CACHE_KEY = 'shms.brand_summary';

    /**
     * Lightweight cached institution name & logo URL for sidebar, header, and login branding.
     *
     * @return array{name: string, logo_url: ?string}
     */
    public function brandSummary(): array
    {
        return Cache::remember(self::BRAND_CACHE_KEY, 300, function (): array {
            $rows = AppSetting::whereIn('key', ['institution_name', 'institution_logo_path'])
                ->pluck('value', 'key');

            $name = trim((string) ($rows['institution_name'] ?? ''));
            $logoPath = (string) ($rows['institution_logo_path'] ?? '');
            $logoUrl = null;

            if ($logoPath !== '' && Storage::disk('public')->exists($logoPath)) {
                $fullPath = Storage::disk('public')->path($logoPath);
                $logoUrl = route('branding.logo', ['v' => @filemtime($fullPath) ?: 1]);
            }

            return [
                'name' => $name !== '' ? $name : 'SHMS',
                'logo_url' => $logoUrl,
            ];
        });
    }

    public static function clearBrandCache(): void
    {
        Cache::forget(self::BRAND_CACHE_KEY);
    }

    /**
     * Load the complete institutional Company Profile used across Invoices, Receipts, and PDFs.
     *
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $logoPath = (string) AppSetting::getVal('institution_logo_path', '');
        $logoDataUri = null;
        $logoUrl = null;

        if ($logoPath !== '' && Storage::disk('public')->exists($logoPath)) {
            $fullPath = Storage::disk('public')->path($logoPath);
            $mime = @mime_content_type($fullPath) ?: 'image/png';
            $raw = @file_get_contents($fullPath);
            if ($raw !== false) {
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode($raw);
            }
            $logoUrl = route('branding.logo', ['v' => @filemtime($fullPath) ?: 1]);
        }

        return [
            'name' => AppSetting::getVal('institution_name', 'Pillimissanah Foundation (PIMIFO) Sober House'),
            'tagline' => AppSetting::getVal('institution_tagline', 'Residential Addiction Recovery & Rehabilitation Centre'),
            'reg_no' => AppSetting::getVal('institution_reg_no', ''),
            'tin' => AppSetting::getVal('institution_tin', ''),
            'address' => AppSetting::getVal('institution_address', 'P.O. Box 36259, Kigamboni, Dar es Salaam, Tanzania'),
            'phone' => AppSetting::getVal('institution_phone', '+255 715 744 464'),
            'phone_alt' => AppSetting::getVal('institution_phone_alt', ''),
            'email' => AppSetting::getVal('institution_email', 'info@pimifo.or.tz'),
            'website' => AppSetting::getVal('institution_website', 'https://pimifo.or.tz'),
            'bank_name' => AppSetting::getVal('institution_bank_name', ''),
            'bank_account_name' => AppSetting::getVal('institution_bank_account_name', ''),
            'bank_account_no' => AppSetting::getVal('institution_bank_account_no', ''),
            'bank_branch' => AppSetting::getVal('institution_bank_branch', ''),
            'mobile_money' => AppSetting::getVal('institution_mobile_money', ''),
            'payment_instructions' => AppSetting::getVal(
                'invoice_payment_instructions',
                'Pay via Cash at the Centre Cashier Counter, M-Pesa, Mixx by Yas, Airtel Money, or Official PIMIFO Bank Account. Always request an official SHMS receipt.'
            ),
            'footer_note' => AppSetting::getVal(
                'invoice_footer_note',
                'Thank you for entrusting Pillimissanah Foundation (PIMIFO) with residential recovery care.'
            ),
            'currency' => AppSetting::getVal('default_currency', 'TZS') ?: 'TZS',
            'logo_path' => $logoPath,
            'logo_url' => $logoUrl,
            'logo_data_uri' => $logoDataUri,
        ];
    }
}
