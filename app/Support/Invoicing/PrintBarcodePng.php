<?php

namespace App\Support\Invoicing;

final class PrintBarcodePng
{
    /**
     * Standard Code 128 bar/space width patterns (indices 0..106).
     *
     * @var array<int, string>
     */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    public static function dataUri(string $value, int $barWidth = 2, int $height = 48): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $codes = self::encodeCode128B($value);
        if ($codes === []) {
            return null;
        }

        $modules = '';
        foreach ($codes as $code) {
            $modules .= self::PATTERNS[$code];
        }

        $quietZone = 10;
        $totalModules = $quietZone * 2;
        $len = strlen($modules);
        for ($i = 0; $i < $len; $i++) {
            $totalModules += (int) $modules[$i];
        }

        $imgWidth = $totalModules * $barWidth;

        if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            $img = imagecreatetruecolor($imgWidth, $height);
            if ($img === false) {
                return self::svgDataUri($modules, $quietZone, $barWidth, $height, $imgWidth);
            }

            $white = imagecolorallocate($img, 255, 255, 255);
            $black = imagecolorallocate($img, 0, 0, 0);
            imagefill($img, 0, 0, $white);

            $x = $quietZone * $barWidth;
            $isBar = true;
            for ($i = 0; $i < $len; $i++) {
                $w = ((int) $modules[$i]) * $barWidth;
                if ($isBar && $w > 0) {
                    imagefilledrectangle($img, $x, 0, $x + $w - 1, $height - 1, $black);
                }
                $x += $w;
                $isBar = ! $isBar;
            }

            ob_start();
            imagepng($img);
            $png = ob_get_clean();
            imagedestroy($img);

            if (is_string($png) && $png !== '') {
                return 'data:image/png;base64,'.base64_encode($png);
            }
        }

        return self::svgDataUri($modules, $quietZone, $barWidth, $height, $imgWidth);
    }

    /**
     * @return list<int>
     */
    private static function encodeCode128B(string $value): array
    {
        $codes = [104]; // Start Code B
        $checksum = 104;
        $pos = 1;

        $len = strlen($value);
        for ($i = 0; $i < $len; $i++) {
            $ord = ord($value[$i]);
            if ($ord < 32 || $ord > 126) {
                continue;
            }
            $code = $ord - 32;
            $codes[] = $code;
            $checksum += $code * $pos;
            $pos++;
        }

        if ($pos === 1) {
            return [];
        }

        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop

        return $codes;
    }

    private static function svgDataUri(string $modules, int $quietZone, int $barWidth, int $height, int $imgWidth): string
    {
        $rects = [];
        $x = $quietZone * $barWidth;
        $isBar = true;
        $len = strlen($modules);

        for ($i = 0; $i < $len; $i++) {
            $w = ((int) $modules[$i]) * $barWidth;
            if ($isBar && $w > 0) {
                $rects[] = sprintf('<rect x="%d" y="0" width="%d" height="%d" fill="#000"/>', $x, $w, $height);
            }
            $x += $w;
            $isBar = ! $isBar;
        }

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d"><rect width="100%%" height="100%%" fill="#fff"/>%s</svg>',
            $imgWidth,
            $height,
            $imgWidth,
            $height,
            implode('', $rects),
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
