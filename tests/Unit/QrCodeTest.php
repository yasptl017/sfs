<?php

use App\Support\QrCode;

test('a QR code is built for a voucher code, with finder patterns and a quiet zone', function () {
    $m = QrCode::matrix('1070022/2');
    expect($m)->toHaveCount(21)->and($m[0])->toHaveCount(21);
    // three finder patterns: dark 7x7 ring corners
    expect([$m[0][0], $m[0][6], $m[6][0], $m[0][14], $m[0][20], $m[14][0], $m[20][0]])->each->toBeTrue();
    expect($m[3][3])->toBeTrue()->and($m[1][1])->toBeFalse();
    expect(QrCode::svg('1070022/2'))->toStartWith('<svg')->toContain('viewBox="0 0 29 29"');   // 21 modules + 4 quiet each side
    expect(QrCode::matrix(''))->toBe([])->and(QrCode::matrix(str_repeat('x', 107)))->toBe([]);   // nothing to encode / too long
    expect(count(QrCode::matrix(str_repeat('x', 100))))->toBe(41);   // version 6
});
