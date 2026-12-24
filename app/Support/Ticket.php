<?php

namespace App\Support;

use Closure;

class Ticket
{
    /** Tanpa I, L, O, 0, 1 supaya tidak salah baca saat disebutkan lisan di pos. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function token(int $length = 8): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $out;
    }

    public static function digits(Closure $taken): string
    {
        do {
            $token = (string) random_int(100000, 999999);
        } while ($taken($token));

        return $token;
    }

    public static function code(string $prefix, string $model): string
    {
        do {
            $code = $prefix.'-'.self::token(5);
        } while ($model::where('code', $code)->exists());

        return $code;
    }
}
