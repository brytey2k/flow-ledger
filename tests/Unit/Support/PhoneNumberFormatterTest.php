<?php

declare(strict_types=1);
use App\Support\PhoneNumberFormatter;

test('dial code map returns array of country codes', function () {
    $map = PhoneNumberFormatter::dialCodeMap();

    expect($map)->toBeArray();
    expect($map)->not->toBeEmpty();
});
test('dial code map contains ghana', function () {
    $map = PhoneNumberFormatter::dialCodeMap();

    expect($map)->toHaveKey('GH');
    expect($map['GH'])->toBe('+233');
});
test('dial code map contains nigeria', function () {
    $map = PhoneNumberFormatter::dialCodeMap();

    expect($map)->toHaveKey('NG');
    expect($map['NG'])->toBe('+234');
});
test('dial code map contains us and canada with same code', function () {
    $map = PhoneNumberFormatter::dialCodeMap();

    expect($map)->toHaveKey('US');
    expect($map)->toHaveKey('CA');
    expect($map['US'])->toBe('+1');
    expect($map['CA'])->toBe('+1');
});
test('dial code map contains 19 countries', function () {
    $map = PhoneNumberFormatter::dialCodeMap();

    expect($map)->toHaveCount(19);
});
test('assemble returns null for empty local number', function () {
    $result = PhoneNumberFormatter::assemble('GH', '');

    expect($result)->toBeNull();
});
test('assemble returns null for null local number', function () {
    $result = PhoneNumberFormatter::assemble('GH', null);

    expect($result)->toBeNull();
});
test('assemble returns null for whitespace only local number', function () {
    $result = PhoneNumberFormatter::assemble('GH', '   ');

    expect($result)->toBeNull();
});
test('assemble returns null for non digit only local number', function () {
    $result = PhoneNumberFormatter::assemble('GH', '---');

    expect($result)->toBeNull();
});
test('assemble prepends ghana dial code', function () {
    $result = PhoneNumberFormatter::assemble('GH', '244000000');

    expect($result)->toBe('+233244000000');
});
test('assemble prepends nigeria dial code', function () {
    $result = PhoneNumberFormatter::assemble('NG', '8012345678');

    expect($result)->toBe('+2348012345678');
});
test('assemble strips leading zeros from local number', function () {
    $result = PhoneNumberFormatter::assemble('GH', '0244000000');

    expect($result)->toBe('+233244000000');
});
test('assemble strips non digit characters from local number', function () {
    $result = PhoneNumberFormatter::assemble('GH', '024-400-0000');

    expect($result)->toBe('+233244000000');
});
test('assemble returns raw digits for unknown country code', function () {
    $result = PhoneNumberFormatter::assemble('XX', '123456789');

    expect($result)->toBe('123456789');
});
test('assemble is case insensitive for country code', function () {
    $lower = PhoneNumberFormatter::assemble('gh', '244000000');
    $upper = PhoneNumberFormatter::assemble('GH', '244000000');

    expect($lower)->toBe($upper);
});
test('assemble handles null country code', function () {
    $result = PhoneNumberFormatter::assemble(null, '244000000');

    expect($result)->toBe('244000000');
});
test('assemble prepends us dial code', function () {
    $result = PhoneNumberFormatter::assemble('US', '2125551234');

    expect($result)->toBe('+12125551234');
});
test('assemble prepends kenya dial code', function () {
    $result = PhoneNumberFormatter::assemble('KE', '722000000');

    expect($result)->toBe('+254722000000');
});
test('split returns default gh for empty string', function () {
    [$country, $local] = PhoneNumberFormatter::split('');

    expect($country)->toBe('GH');
    expect($local)->toBe('');
});
test('split returns default gh for null', function () {
    [$country, $local] = PhoneNumberFormatter::split(null);

    expect($country)->toBe('GH');
    expect($local)->toBe('');
});
test('split extracts ghana from international number', function () {
    [$country, $local] = PhoneNumberFormatter::split('+233244000000');

    expect($country)->toBe('GH');
    expect($local)->toBe('244000000');
});
test('split extracts nigeria from international number', function () {
    [$country, $local] = PhoneNumberFormatter::split('+2348012345678');

    expect($country)->toBe('NG');
    expect($local)->toBe('8012345678');
});
test('split extracts kenya from international number', function () {
    [$country, $local] = PhoneNumberFormatter::split('+254722000000');

    expect($country)->toBe('KE');
    expect($local)->toBe('722000000');
});
test('split returns gh with digits for local number without plus', function () {
    [$country, $local] = PhoneNumberFormatter::split('0244000000');

    expect($country)->toBe('GH');
    expect($local)->toBe('0244000000');
});
test('split returns two element array', function () {
    $result = PhoneNumberFormatter::split('+233244000000');

    expect($result)->toHaveCount(2);
});
test('assemble and split are inverse operations', function () {
    $assembled = PhoneNumberFormatter::assemble('NG', '8012345678');
    expect($assembled)->not->toBeNull();

    [$country, $local] = PhoneNumberFormatter::split($assembled);

    expect($country)->toBe('NG');
    expect($local)->toBe('8012345678');
});

test('assemble recognises a dial code typed into the number field', function (string|null $country, string $typed, string $stored) {
    expect(PhoneNumberFormatter::assemble($country, $typed))->toBe($stored);
})->with([
    'with a plus and spaces' => ['GH', '+233 24 412 3456', '+233244123456'],
    'with a bracketed zero' => ['GH', '+233 (0)24 412 3456', '+233244123456'],
    'without a plus' => ['GH', '233244123456', '+233244123456'],
    'without a plus, keeping the zero' => ['GH', '2330244123456', '+233244123456'],
    'with 00' => ['GH', '00233244123456', '+233244123456'],
    'another country, without a plus' => ['KE', '254722000000', '+254722000000'],
    'a different country from the one chosen' => ['GH', '+44 7911 123456', '+447911123456'],
    'no country chosen' => [null, '+233244123456', '+233244123456'],
]);
test('assemble keeps a local number that happens to start with the dial code', function () {
    expect(PhoneNumberFormatter::assemble('GH', '0233123456'))->toBe('+233233123456');
});
test('is valid accepts complete numbers only', function (string $phone, bool $valid) {
    expect(PhoneNumberFormatter::isValid($phone))->toBe($valid);
})->with([
    ['+233244123456', true],
    ['+447911123456', true],
    ['+23324412345', false],
    ['+2332441234567', false],
    ['+233044123456', false],
    ['+233 24 412 3456', false],
    ["+233244123456\n", false],
    ['233244123456', false],
    ['+4479', false],
    ['+1234567890123456', false],
    ['', false],
]);
test('without repeated dial code fixes only a code stored twice', function (string $phone, string|null $fixed) {
    expect(PhoneNumberFormatter::withoutRepeatedDialCode($phone))->toBe($fixed);
})->with([
    ['+233233244123456', '+233244123456'],
    ['+2332330244123456', '+233244123456'],
    ['+254254722000000', '+254722000000'],
    ['+233244123456', null],
    ['+233233123456', null],
    ['+23323324412345', null],
    ['+494941123456', null],
]);
