<?php

declare(strict_types=1);

use App\Modules\Identity\Services\TotpService;

it('generates valid base32 TOTP secrets and verifies current window codes', function (): void {
    $totp = new TotpService();
    $secret = $totp->generateSecret();
    $now = 1_766_300_000;
    $code = $totp->codeAt($secret, $now);

    expect($secret)->toHaveLength(32)
        ->and($code)->toMatch('/^\d{6}$/')
        ->and($totp->verify($secret, $code, 1, $now))->toBeTrue()
        ->and($totp->verify($secret, $code, 1, $now + 30))->toBeTrue()
        ->and($totp->verify($secret, $code, 0, $now + 90))->toBeFalse()
        ->and($totp->verify($secret, '00000a', 1, $now))->toBeFalse();
});

it('generates unique recovery codes', function (): void {
    $totp = new TotpService();
    $codes = $totp->generateRecoveryCodes(8);

    expect($codes)->toHaveCount(8)
        ->and(array_unique($codes))->toHaveCount(8);
});
