<?php

namespace App\Support;

/**
 * The accounting head of a scheme as the treasury writes it: demand - major - sub major - minor - sub minor (sub head) - detail - object (026-4406-01-101-10-00-C6).
 * Read from the Form 53 scheme table (config/form53.php: major, sub major, minor, sub head), the demand of the operating head ("4406/26 ...") and the object class ("Class-6" -> C6).
 */
class HeadCode
{
    /** @return array{demand: string, major: string, sub_major: string, minor: string, sub_minor: string, detail: string, object: string, code: string}|null null for a scheme that is not in the table */
    public static function parts(?string $scheme, ?string $operatingHead, ?string $class): ?array
    {
        $map = config('form53.schemes')[(string) $scheme] ?? null;
        if (! $map) {
            return null;
        }
        $c = preg_split('/\s+/', trim($map[3])) ?: [];
        if (count($c) < 4) {
            return null;
        }
        $demand = preg_match('#/(\d+)#', (string) $operatingHead, $m) ? $m[1] : '';
        $object = preg_match('/(\d+)\s*$/', (string) $class, $m) ? 'C'.$m[1] : '';
        $p = ['demand' => str_pad($demand, 3, '0', STR_PAD_LEFT), 'major' => $c[0], 'sub_major' => str_pad($c[1], 2, '0', STR_PAD_LEFT), 'minor' => str_pad($c[2], 3, '0', STR_PAD_LEFT),
            'sub_minor' => str_pad($c[3], 2, '0', STR_PAD_LEFT), 'detail' => '00', 'object' => $object];
        $p['code'] = implode('-', $p);

        return $p;
    }
}
