<?php

namespace App\Support;

/** Click-to-chat links (wa.me). Nothing is sent by GrowPOS: the cashier's own WhatsApp opens. */
final class WhatsApp
{
    /** 0812…, +62 812…, 62812… and 812… all become 62812…; anything too short becomes ''. */
    public static function phone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 9 ? $digits : '';
    }

    public static function link(?string $phone, string $text): string
    {
        return 'https://wa.me/'.self::phone($phone).'?text='.rawurlencode($text);
    }
}
