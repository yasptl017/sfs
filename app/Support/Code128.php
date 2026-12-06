<?php

namespace App\Support;

/** Code 128 (set B) barcode as an inline SVG - for printing a voucher's code so a scanner can read it. */
class Code128
{
    private const PATTERNS = ['212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313', '231113',
        '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111', '314111', '221411',
        '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111', '111242', '121142', '121241',
        '114212', '124112', '124211', '411212', '421112', '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412',
        '211214', '211232', '2331112'];

    private const START_B = 104;

    private const STOP = 106;

    /** Module widths (1 = narrowest bar) for the text, quiet zones not included. */
    public static function modules(string $text): array
    {
        $values = [self::START_B];
        foreach (str_split($text) as $i => $ch) {
            $v = ord($ch) - 32;
            if ($v < 0 || $v > 94) {
                throw new \InvalidArgumentException('Character not available in Code 128 set B.');
            }
            $values[] = $v;
        }
        $sum = self::START_B;
        foreach (array_slice($values, 1) as $i => $v) {
            $sum += ($i + 1) * $v;
        }
        $values[] = $sum % 103;
        $values[] = self::STOP;

        return array_map('intval', str_split(implode('', array_map(fn ($v) => self::PATTERNS[$v], $values))));
    }

    public static function svg(string $text, int $height = 50, float $module = 1.6): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', $text);
        if ($text === '') {
            return '';
        }
        $quiet = 10;
        $x = $quiet * $module;
        $bars = '';
        foreach (self::modules($text) as $i => $w) {
            if ($i % 2 === 0) {
                $bars .= '<rect x="'.round($x, 2).'" y="0" width="'.round($w * $module, 2).'" height="'.$height.'"/>';
            }
            $x += $w * $module;
        }
        $width = round($x + $quiet * $module, 2);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'" role="img" aria-label="Barcode '.e($text).'"><rect width="100%" height="100%" fill="#fff"/><g fill="#000">'.$bars.'</g></svg>';
    }
}
