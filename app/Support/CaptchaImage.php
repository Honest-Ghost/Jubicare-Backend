<?php

namespace App\Support;

/** Renders a small distorted SVG captcha as a data URI (no image libraries needed). */
final class CaptchaImage
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function randomText(int $length): string
    {
        $text = '';
        for ($i = 0; $i < $length; $i++) {
            $text .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $text;
    }

    public static function dataUri(string $text): string
    {
        $width = 140;
        $height = 48;
        $parts = [];
        for ($i = 0; $i < 6; $i++) {
            $parts[] = sprintf(
                '<path d="M%d %d Q%d %d %d %d" stroke="#%s" stroke-width="1.4" fill="none" opacity="0.55"/>',
                random_int(0, 30), random_int(5, 43), random_int(40, 100), random_int(0, 48),
                random_int(110, 140), random_int(5, 43), self::color(),
            );
        }
        foreach (str_split($text) as $i => $char) {
            $parts[] = sprintf(
                '<text x="%d" y="%d" transform="rotate(%d %d %d)" font-family="Verdana, sans-serif" font-size="%d" font-weight="700" fill="#%s">%s</text>',
                18 + $i * 28 + random_int(-3, 3), 34 + random_int(-4, 4), random_int(-22, 22),
                18 + $i * 28, 30, random_int(24, 30), self::color(), $char,
            );
        }
        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d"><rect width="100%%" height="100%%" fill="#f3f6fb"/>%s</svg>',
            $width, $height, $width, $height, implode('', $parts),
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private static function color(): string
    {
        return ['1f3b63', '0b4f9e', '334155', '7c2d12', '14532d'][random_int(0, 4)];
    }
}
