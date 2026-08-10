<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class EncryptionService
{
    /**
     * Encrypt a sensitive value.
     *
     * @param mixed $value
     * @return string
     */
    public function encrypt($value): string
    {
        if (empty($value)) {
            return '';
        }
        return Crypt::encryptString((string) $value);
    }

    /**
     * Decrypt a sensitive value.
     *
     * @param string $payload
     * @return string|null
     */
    public function decrypt(?string $payload): ?string
    {
        if (empty($payload)) {
            return null;
        }

        try {
            return Crypt::decryptString($payload);
        } catch (DecryptException $e) {
            return null;
        }
    }
}
