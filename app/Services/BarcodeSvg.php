<?php

namespace App\Services;

class BarcodeSvg
{
    /**
     * Code 39 encoding table (bar/space widths: 1=narrow, 2=wide, 9 elements per char).
     */
    private const CODE39 = [
        '0' => '111221211', '1' => '211211112', '2' => '112211112', '3' => '212211111',
        '4' => '111221112', '5' => '211221111', '6' => '112221111', '7' => '111211212',
        '8' => '211211211', '9' => '112211211', 'A' => '211112112', 'B' => '112112112',
        'C' => '212112111', 'D' => '111122112', 'E' => '211122111', 'F' => '112122111',
        'G' => '111112212', 'H' => '211112211', 'I' => '112112211', 'J' => '111122211',
        'K' => '211111122', 'L' => '112111122', 'M' => '212111121', 'N' => '111121122',
        'O' => '211121121', 'P' => '112121121', 'Q' => '111111222', 'R' => '211111221',
        'S' => '112111221', 'T' => '111121221', 'U' => '221111112', 'V' => '122111112',
        'W' => '222111111', 'X' => '121121112', 'Y' => '221121111', 'Z' => '122121111',
        '-' => '121111212', '.' => '221111211', ' ' => '122111211', '*' => '121121211',
    ];

    /**
     * Render a scannable Code 39 SVG barcode for sample tube labels.
     */
    public static function render(string $value, int $height = 42): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9\-\. ]/', '', $value) ?: 'SAMPLE');
        $encoded = '*' . $clean . '*';

        $x = 4;
        $rects = '';
        $narrow = 1.6;
        $wide = 3.8;

        foreach (str_split($encoded) as $char) {
            $pattern = self::CODE39[$char] ?? self::CODE39['-'];
            for ($i = 0; $i < 9; $i++) {
                $w = $pattern[$i] === '2' ? $wide : $narrow;
                if ($i % 2 === 0) {
                    $rects .= "<rect x=\"{$x}\" y=\"0\" width=\"{$w}\" height=\"{$height}\" fill=\"#0f172a\"/>";
                }
                $x += $w;
            }
            $x += $narrow; // inter-character gap
        }

        $totalWidth = $x + 4;
        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalWidth} {$height}\" class=\"w-full h-10\" preserveAspectRatio=\"none\">{$rects}</svg>";
    }
}
