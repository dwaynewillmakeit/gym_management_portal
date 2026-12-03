<?php

namespace App\Support\Communication;

/**
 * WhatsApp click-to-chat links (C72, R54). The app sends nothing itself:
 * the link opens WhatsApp on the staff member's device with the text filled in.
 */
final class WhatsApp
{
    /** International number without "+", or null when the phone can't be used. */
    public static function number(?string $telephone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $telephone);
        $country = (string) config('gym.whatsapp_country_code', '1');
        $area = (string) config('gym.whatsapp_area_code', '876');

        return match (true) {
            strlen($digits) === 7 => $country . $area . $digits,
            strlen($digits) === 10 => $country . $digits,
            strlen($digits) === 11 && str_starts_with($digits, $country) => $digits,
            default => null,
        };
    }

    public static function link(string $number, string $text): string
    {
        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }
}
