<?php

declare(strict_types=1);

use App\Support\IndianIdentifierValidator;

it('validates Indian trade identifier formats without claiming govt verification', function (): void {
    expect(IndianIdentifierValidator::isValidPan('ABCDE1234F'))->toBeTrue()
        ->and(IndianIdentifierValidator::isValidPan('INVALID'))->toBeFalse()
        ->and(IndianIdentifierValidator::isValidGstin('24ABCDE1234F1Z5'))->toBeTrue()
        ->and(IndianIdentifierValidator::isValidGstin('24ABCDE1234F'))->toBeFalse()
        ->and(IndianIdentifierValidator::isValidIec('ABCDE1234F'))->toBeTrue()
        ->and(IndianIdentifierValidator::isValidIec('0312345678'))->toBeTrue()
        ->and(IndianIdentifierValidator::isValidIec('12345'))->toBeFalse()
        ->and(IndianIdentifierValidator::isValidLlpin('AAB-1234'))->toBeTrue()
        ->and(IndianIdentifierValidator::isValidAdCode('0240012'))->toBeTrue()
        ->and(IndianIdentifierValidator::isValidSwift('HDFCINBBXXX'))->toBeTrue();
});
