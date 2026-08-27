<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

class OneTimeCodeService
{
    public function hash(string $code): string
    {
        return Hash::make($code);
    }

    public function verify(string $code, string $storedHash): bool
    {
        if ($storedHash === '') return false;

        // Compatibilidade durante a troca: códigos emitidos antes da 2.7.31
        // usavam SHA-256. Novos códigos usam o password hasher do Laravel.
        if (strlen($storedHash) === 64 && ctype_xdigit($storedHash)) {
            return hash_equals(strtolower($storedHash), hash('sha256', $code));
        }

        try {
            return Hash::check($code, $storedHash);
        } catch (\Throwable) {
            return false;
        }
    }
}
