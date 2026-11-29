<?php

namespace App\Support\Invoicing;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Zero-dependency Arabic Presentation Forms-B shaper for Dompdf.
 * Shapes connected Arabic letters and reverses Arabic runs to visual LTR order
 * so Dompdf (which lacks native BiDi/shaping) renders crisp, connected RTL Arabic.
 */
final class ArabicPdfShaper
{
    /**
     * Map of Arabic base character => [isolated, final, initial, medial].
     * Initial/medial are null for right-joining-only letters.
     *
     * @var array<string, array{0: string, 1: string, 2: ?string, 3: ?string}>
     */
    private const FORMS = [
        "\u{0621}" => ["\u{FE80}", "\u{FE80}", null, null], // ء
        "\u{0622}" => ["\u{FE81}", "\u{FE82}", null, null], // آ
        "\u{0623}" => ["\u{FE83}", "\u{FE84}", null, null], // أ
        "\u{0624}" => ["\u{FE85}", "\u{FE86}", null, null], // ؤ
        "\u{0625}" => ["\u{FE87}", "\u{FE88}", null, null], // إ
        "\u{0626}" => ["\u{FE89}", "\u{FE8A}", "\u{FE8B}", "\u{FE8C}"], // ئ
        "\u{0627}" => ["\u{FE8D}", "\u{FE8E}", null, null], // ا
        "\u{0628}" => ["\u{FE8F}", "\u{FE90}", "\u{FE91}", "\u{FE92}"], // ب
        "\u{0629}" => ["\u{FE93}", "\u{FE94}", null, null], // ة
        "\u{062A}" => ["\u{FE95}", "\u{FE96}", "\u{FE97}", "\u{FE98}"], // ت
        "\u{062B}" => ["\u{FE99}", "\u{FE9A}", "\u{FE9B}", "\u{FE9C}"], // ث
        "\u{062C}" => ["\u{FE9D}", "\u{FE9E}", "\u{FE9F}", "\u{FEA0}"], // ج
        "\u{062D}" => ["\u{FEA1}", "\u{FEA2}", "\u{FEA3}", "\u{FEA4}"], // ح
        "\u{062E}" => ["\u{FEA5}", "\u{FEA6}", "\u{FEA7}", "\u{FEA8}"], // خ
        "\u{062F}" => ["\u{FEA9}", "\u{FEAA}", null, null], // د
        "\u{0630}" => ["\u{FEAB}", "\u{FEAC}", null, null], // ذ
        "\u{0631}" => ["\u{FEAD}", "\u{FEAE}", null, null], // ر
        "\u{0632}" => ["\u{FEAF}", "\u{FEB0}", null, null], // ز
        "\u{0633}" => ["\u{FEB1}", "\u{FEB2}", "\u{FEB3}", "\u{FEB4}"], // س
        "\u{0634}" => ["\u{FEB5}", "\u{FEB6}", "\u{FEB7}", "\u{FEB8}"], // ش
        "\u{0635}" => ["\u{FEB9}", "\u{FEBA}", "\u{FEBB}", "\u{FEBC}"], // ص
        "\u{0636}" => ["\u{FEBD}", "\u{FEBE}", "\u{FEBF}", "\u{FEC0}"], // ض
        "\u{0637}" => ["\u{FEC1}", "\u{FEC2}", "\u{FEC3}", "\u{FEC4}"], // ط
        "\u{0638}" => ["\u{FEC5}", "\u{FEC6}", "\u{FEC7}", "\u{FEC8}"], // ظ
        "\u{0639}" => ["\u{FEC9}", "\u{FECA}", "\u{FECB}", "\u{FECC}"], // ع
        "\u{063A}" => ["\u{FECD}", "\u{FECE}", "\u{FECF}", "\u{FED0}"], // غ
        "\u{0640}" => ["\u{0640}", "\u{0640}", "\u{0640}", "\u{0640}"], // ـ
        "\u{0641}" => ["\u{FED1}", "\u{FED2}", "\u{FED3}", "\u{FED4}"], // ف
        "\u{0642}" => ["\u{FED5}", "\u{FED6}", "\u{FED7}", "\u{FED8}"], // ق
        "\u{0643}" => ["\u{FED9}", "\u{FEDA}", "\u{FEDB}", "\u{FEDC}"], // ك
        "\u{0644}" => ["\u{FEDD}", "\u{FEDE}", "\u{FEDF}", "\u{FEE0}"], // ل
        "\u{0645}" => ["\u{FEE1}", "\u{FEE2}", "\u{FEE3}", "\u{FEE4}"], // م
        "\u{0646}" => ["\u{FEE5}", "\u{FEE6}", "\u{FEE7}", "\u{FEE8}"], // ن
        "\u{0647}" => ["\u{FEE9}", "\u{FEEA}", "\u{FEEB}", "\u{FEEC}"], // ه
        "\u{0648}" => ["\u{FEED}", "\u{FEEE}", null, null], // و
        "\u{0649}" => ["\u{FEEF}", "\u{FEF0}", null, null], // ى
        "\u{064A}" => ["\u{FEF1}", "\u{FEF2}", "\u{FEF3}", "\u{FEF4}"], // ي
    ];

    /**
     * Lam + Alef ligatures => [isolated, final].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const LAM_ALEF = [
        "\u{0622}" => ["\u{FEF5}", "\u{FEF6}"], // لآ
        "\u{0623}" => ["\u{FEF7}", "\u{FEF8}"], // لأ
        "\u{0625}" => ["\u{FEF9}", "\u{FEFA}"], // لإ
        "\u{0627}" => ["\u{FEFB}", "\u{FEFC}"], // لا
    ];

    public static function shapeHtml(string $html): string
    {
        if (! preg_match('/\p{Arabic}/u', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) {
            return $html;
        }

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//text()') ?: [] as $node) {
            $parent = $node->parentNode;
            if ($parent instanceof DOMElement && in_array(strtolower($parent->tagName), ['script', 'style'], true)) {
                continue;
            }

            $text = $node->nodeValue ?? '';
            if ($text === '' || ! preg_match('/\p{Arabic}/u', $text)) {
                continue;
            }

            $node->nodeValue = self::shapeText($text);
        }

        $out = $dom->saveHTML();

        return is_string($out) ? (preg_replace('/^\s*<\?xml\s+encoding="UTF-8"\??>\s*/i', '', $out) ?? $out) : $html;
    }

    public static function shapeText(string $text): string
    {
        // Strip Arabic diacritics/tashkeel that break Dompdf glyph widths.
        $clean = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text) ?? $text;
        $chars = preg_split('//u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($chars) || $chars === []) {
            return $text;
        }

        $shaped = self::connectGlyphs($chars);

        return self::reorderForDompdf($shaped);
    }

    /**
     * @param  list<string>  $chars
     * @return list<string>
     */
    private static function connectGlyphs(array $chars): array
    {
        $out = [];
        $count = count($chars);

        for ($i = 0; $i < $count; $i++) {
            $c = $chars[$i];
            if (! isset(self::FORMS[$c])) {
                $out[] = $c;

                continue;
            }

            $prev = $i > 0 ? $chars[$i - 1] : null;
            $next = $i + 1 < $count ? $chars[$i + 1] : null;

            $prevJoinsLeft = $prev !== null && isset(self::FORMS[$prev]) && self::FORMS[$prev][2] !== null;

            // Handle Lam-Alef ligatures.
            if ($c === "\u{0644}" && $next !== null && isset(self::LAM_ALEF[$next])) {
                $out[] = $prevJoinsLeft ? self::LAM_ALEF[$next][1] : self::LAM_ALEF[$next][0];
                $i++;

                continue;
            }

            $canJoinLeft = self::FORMS[$c][2] !== null;
            $nextJoinsRight = $next !== null && isset(self::FORMS[$next]);

            if ($prevJoinsLeft && $canJoinLeft && $nextJoinsRight) {
                $out[] = self::FORMS[$c][3] ?? self::FORMS[$c][0];
            } elseif ($prevJoinsLeft) {
                $out[] = self::FORMS[$c][1];
            } elseif ($canJoinLeft && $nextJoinsRight) {
                $out[] = self::FORMS[$c][2] ?? self::FORMS[$c][0];
            } else {
                $out[] = self::FORMS[$c][0];
            }
        }

        return $out;
    }

    /**
     * Reverses RTL text into visual LTR order while keeping embedded Latin/digit runs forward.
     *
     * @param  list<string>  $glyphs
     */
    private static function reorderForDompdf(array $glyphs): string
    {
        $str = implode('', $glyphs);

        // Split into tokens: Latin/digits runs vs everything else.
        $tokens = preg_split('/([A-Za-z0-9][A-Za-z0-9.,:\/\-+%]*)/u', $str, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (! is_array($tokens)) {
            return $str;
        }

        $visual = [];
        foreach (array_reverse($tokens) as $token) {
            if (preg_match('/^[A-Za-z0-9]/u', $token)) {
                $visual[] = $token;
            } else {
                $parts = preg_split('//u', $token, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $visual[] = implode('', array_reverse($parts));
            }
        }

        return implode('', $visual);
    }
}
