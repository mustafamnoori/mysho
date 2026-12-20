<?php

namespace App\Services;

class EmailTemplateRenderer
{
    /**
     * يستبدل {{placeholders}} بقيم نصية آمنة للعرض داخل HTML.
     *
     * @param  array<string, mixed>  $variables
     */
    public static function html(?string $text, array $variables = []): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $safe = e($text);

        foreach ($variables as $key => $value) {
            $safe = str_replace('{{' . $key . '}}', e((string) $value), $safe);
        }

        return nl2br($safe, false);
    }

    /**
     * نسخة نصية بسيطة تُستخدم في عناوين الرسائل.
     *
     * @param  array<string, mixed>  $variables
     */
    public static function plain(?string $text, array $variables = []): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $replacements = [];

        foreach ($variables as $key => $value) {
            $replacements['{{' . $key . '}}'] = (string) $value;
        }

        return strtr($text, $replacements);
    }
}
