<?php

namespace App\Support;

class Phone
{
    public static function waLink(string $phone, string $text = ''): string
    {
        $n = preg_replace('/\D/', '', $phone);
        $n = str_starts_with($n, '0') ? '62'.substr($n, 1) : $n;

        return "https://wa.me/{$n}".($text !== '' ? '?text='.rawurlencode($text) : '');
    }
}
