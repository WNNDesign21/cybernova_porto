<?php

namespace App\Services;

class DatabaseUlidHelper
{
    /**
     * Mengonversi string UUID/ULID menjadi format BINARY(16) MySQL.
     */
    public static function formatToBin(string $uuid): string
    {
        $hex = str_replace('-', '', $uuid);
        return pack('H*', $hex);
    }

    /**
     * Mengonversi representasi biner BINARY(16) menjadi string UUID/ULID standar.
     */
    public static function formatToUuid(string $bin): string
    {
        $hex = unpack('H*', $bin)[1];
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split($hex, 4));
    }
}
