<?php

use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('security');

test('security headers are on every response', function () {
    $response = $this->get('/up');

    $response->assertOk();
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $permissions = $response->headers->get('Permissions-Policy');
    expect($permissions)->toContain('camera=()')
        ->and($permissions)->toContain('microphone=()')
        ->and($permissions)->toContain('geolocation=()');

    $csp = $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->and($csp)->toContain("frame-ancestors 'none'")
        ->and($csp)->toContain("form-action 'self'");
});

test('headers are on the panel login page too', function () {
    $response = $this->get('/app/login');

    $response->assertOk();
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
});
