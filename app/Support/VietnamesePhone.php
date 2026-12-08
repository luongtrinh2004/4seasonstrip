<?php

namespace App\Support;

/**
 * Chuẩn hóa và kiểm tra số điện thoại Việt Nam.
 *
 * Dạng lưu trong database: số nội địa bắt đầu bằng 0, chỉ gồm chữ số.
 * Ví dụ: "+84 912-345-678", "84912345678", "0912 345 678" → "0912345678".
 */
final class VietnamesePhone
{
    /**
     * Di động: 03x, 05x, 07x, 08x, 09x (10 số).
     * Cố định: 02x (11 số).
     */
    public const REGEX = '/^0(?:[35789]\d{8}|2\d{9})$/';

    public const EXAMPLE = '0912345678';

    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value) || ! preg_match('/^\+?[0-9 ().-]+$/', trim($value))) {
            return $value;
        }

        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public static function isValid(?string $value): bool
    {
        return is_string($value) && preg_match(self::REGEX, $value) === 1;
    }

    /** "0912345678" → "84912345678" (định dạng quốc tế). */
    public static function toInternational(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '0') ? '84'.substr($digits, 1) : $digits;
    }
}
