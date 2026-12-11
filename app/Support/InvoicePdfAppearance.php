<?php

namespace App\Support;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Validator;

final class InvoicePdfAppearance
{
    public const SETTING = 'invoice_pdf_appearance';

    public const DEFAULTS = [
        'layout' => null,
        'accent_color' => null,
        'font' => null,
        'paper_size' => null,
        'logo_height' => 50,
        'show_logo' => true,
        'show_shipping_address' => true,
        'show_item_numbers' => true,
        'show_item_descriptions' => true,
        'show_notes' => true,
        'footer' => null,
    ];

    public const LAYOUTS = ['invoice1', 'invoice2', 'invoice3'];

    public const FONTS = ['DejaVu Sans', 'DejaVu Serif'];

    public const PAPER_SIZES = ['a4', 'letter'];

    public static function rules(): array
    {
        return [
            'layout' => ['nullable', 'in:'.implode(',', self::LAYOUTS)],
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'font' => ['nullable', 'in:'.implode(',', self::FONTS)],
            'paper_size' => ['nullable', 'in:'.implode(',', self::PAPER_SIZES)],
            'logo_height' => ['sometimes', 'required', 'integer:strict', 'min:20', 'max:60'],
            'show_logo' => ['sometimes', 'required', 'boolean:strict'],
            'show_shipping_address' => ['sometimes', 'required', 'boolean:strict'],
            'show_item_numbers' => ['sometimes', 'required', 'boolean:strict'],
            'show_item_descriptions' => ['sometimes', 'required', 'boolean:strict'],
            'show_notes' => ['sometimes', 'required', 'boolean:strict'],
            'footer' => ['nullable', 'string', 'max:350'],
        ];
    }

    public static function forCompany(int $company_id): array
    {
        $stored = json_decode(CompanySetting::getSetting(self::SETTING, $company_id) ?? '{}', true);
        $validator = Validator::make(is_array($stored) ? $stored : [], self::rules());

        return $validator->passes() ? $validator->validated() + self::DEFAULTS : self::DEFAULTS;
    }

    public static function accentInk(?string $accent_color): ?string
    {
        if ($accent_color && self::headerTextColor($accent_color) === '#000000') {
            return '#404040';
        }

        return $accent_color;
    }

    public static function headerTextColor(string $accent_color): string
    {
        [$red, $green, $blue] = array_map('hexdec', str_split(substr($accent_color, 1), 2));
        $channels = array_map(function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, [$red, $green, $blue]);
        $luminance = $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;

        return $luminance > 0.179 ? '#000000' : '#ffffff';
    }
}
