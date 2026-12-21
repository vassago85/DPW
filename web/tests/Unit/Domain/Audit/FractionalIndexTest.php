<?php

use App\Domain\Audit\FractionalIndex;

it('loads the shared fixture', function () {
    expect(fractionalIndexFixture())->toHaveKey('cases');
});

it('produces a key strictly between a and b', function (?string $a, ?string $b) {
    $k = FractionalIndex::between($a, $b);

    expect(FractionalIndex::isValid($k))->toBeTrue();
    if ($a !== null) {
        expect(strcmp($a, $k) < 0)->toBeTrue("Expected $a < $k");
    }
    if ($b !== null) {
        expect(strcmp($k, $b) < 0)->toBeTrue("Expected $k < $b");
    }
})->with(fractionalIndexCases());

it('rejects invalid keys', function (string $bad) {
    expect(FractionalIndex::isValid($bad))->toBeFalse();
})->with(fractionalIndexInvalid());

it('can be called a hundred times to split the same slot', function () {
    $left = 'A';
    $right = 'B';
    $prev = $left;
    for ($i = 0; $i < 100; $i++) {
        $k = FractionalIndex::between($prev, $right);
        expect(FractionalIndex::isValid($k))->toBeTrue();
        expect(strcmp($prev, $k) < 0)->toBeTrue("iter $i: $prev < $k");
        expect(strcmp($k, $right) < 0)->toBeTrue("iter $i: $k < $right");
        $prev = $k;
    }
});
