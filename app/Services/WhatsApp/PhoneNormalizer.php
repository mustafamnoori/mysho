<?php

namespace App\Services\WhatsApp;

/**
 * يوحّد أرقام الهاتف إلى صيغة دولية بدون علامة + (مثال: 9647701234567).
 */
class PhoneNormalizer
{
    public static function normalize(?string $raw, ?string $countryCode = '964'): ?string
    {
        $value = trim((string) $raw);

        if ($value === '') {
            return null;
        }

        $hadPlus = str_starts_with($value, '+');
        $digits = (string) preg_replace('/\D+/', '', $value);
        $country = (string) preg_replace('/\D+/', '', (string) ($countryCode ?: '964'));

        if ($country === '') {
            $country = '964';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = $country . substr($digits, 1);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '7')) {
            $digits = $country . $digits;
        }

        $length = strlen($digits);

        if ($length < 8 || $length > 15) {
            return null;
        }

        if (! str_starts_with($digits, $country) && ! ($hadPlus && $length >= 10)) {
            return null;
        }

        // أرقام العراق: 964 ثم 7 ثم 9 أرقام.
        if ($country === '964' && $digits !== '' && ! preg_match('/^9647\d{9}$/', $digits)) {
            return null;
        }

        return $digits;
    }

    public static function format(?string $raw, ?string $countryCode = '964'): ?string
    {
        $normalized = self::normalize($raw, $countryCode);

        return $normalized ? '+' . $normalized : null;
    }
}
