<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Shared fractional-index fixture (docs/fixtures/fractional-index.json).
 * Both the PHP helper and the Android (Kotlin) port read it.
 *
 * @return array<string, mixed>
 */
function fractionalIndexFixture(): array
{
    $path = dirname(__DIR__, 1).'/../docs/fixtures/fractional-index.json';
    $raw = file_get_contents($path);
    if ($raw === false) {
        throw new RuntimeException("Missing fixture: $path");
    }

    /** @var array<string, mixed> $decoded */
    $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    return $decoded;
}

/**
 * @return iterable<string, array{?string, ?string}>
 */
function fractionalIndexCases(): iterable
{
    $fx = fractionalIndexFixture();
    foreach ($fx['cases'] as $c) {
        yield $c['name'] => [$c['a'], $c['b']];
    }
}

/**
 * @return iterable<string, array{string}>
 */
function fractionalIndexInvalid(): iterable
{
    $fx = fractionalIndexFixture();
    foreach ($fx['invalid'] as $bad) {
        yield 'invalid: '.var_export($bad, true) => [$bad];
    }
}
