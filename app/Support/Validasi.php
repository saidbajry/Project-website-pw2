<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** Aturan validasi bersama untuk data sensitif (nomor WhatsApp, kata sandi). */
class Validasi
{
    public const PHONE = '/^(\+?62|0)8[0-9]{7,12}$/';
    public const PHONE_MSG = 'Nomor WhatsApp tidak valid. Gunakan format 08xx atau 62xx (9-14 digit).';

    public static function cleanPhone(?string $p): string
    {
        return preg_replace('/[\s\-\.\(\)]/', '', (string) $p);
    }

    public static function password(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    public static function passwordMessages(): array
    {
        return [
            'password.min' => 'Kata sandi minimal 8 karakter.', 'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.', 'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
