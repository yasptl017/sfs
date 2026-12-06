<?php

use App\Support\Code128;

test('the symbol table is sound and a code decodes back with a valid check digit', function () {
    $patterns = (new ReflectionClass(Code128::class))->getReflectionConstant('PATTERNS')->getValue();
    expect($patterns)->toHaveCount(107)->and(array_unique($patterns))->toHaveCount(107);
    foreach ($patterns as $i => $p) {
        expect(array_sum(str_split($p)))->toBe($i === 106 ? 13 : 11);
    }

    $m = Code128::modules('1070021/0');
    expect(array_sum($m))->toBe(11 * 11 + 13);   // start + 9 chars + check, then the 13-module stop
    $flat = implode('', $m);
    $values = [];
    for ($pos = 0; $pos < strlen($flat) - 7; $pos += 6) {
        $values[] = array_search(substr($flat, $pos, 6), $patterns, true);
    }
    expect(substr($flat, -7))->toBe('2331112');
    $check = array_pop($values);
    $sum = array_shift($values);
    expect($sum)->toBe(104);
    foreach ($values as $i => $v) {
        $sum += ($i + 1) * $v;
    }
    expect($check)->toBe($sum % 103)->and(implode('', array_map(fn ($v) => chr($v + 32), $values)))->toBe('1070021/0');
    expect(Code128::svg('1070021/0'))->toStartWith('<svg')->toContain('<rect');
});
