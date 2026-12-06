<?php

use DickDoodle\Studio\Models\ClaimToken;
use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\ReservationRepository;
use DickDoodle\Studio\Services\ClaimService;
use DickDoodle\Studio\Services\ReservationService;

it('atomically prevents a second cart from reserving an original', function () {
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-LOCK',
        'title' => 'Locked Work',
        'medium' => 'Graphite',
        'dimensions' => '10 × 10 cm',
        'completion_date' => now(),
        'status' => 'available',
    ]);
    $service = app(ReservationService::class);

    $first = $service->reserve($artwork->id, 1001);
    $sameCart = $service->reserve($artwork->id, 1001);

    expect($first->id)->toBe($sameCart->id);
    expect(fn () => $service->reserve($artwork->id, 1002))->toThrow(DomainException::class);
});

it('releases expired holds and restores availability', function () {
    $alreadyExpired = app(ReservationRepository::class)->expired()->count();
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-EXPIRE',
        'title' => 'Expiring Work',
        'medium' => 'Charcoal',
        'dimensions' => '10 × 10 cm',
        'completion_date' => now(),
        'status' => 'available',
    ]);
    $service = app(ReservationService::class);
    $reservation = $service->reserve($artwork->id, 2001);
    app(ReservationRepository::class)->update(['expires_at' => now()->subMinute()], $reservation->id);

    expect($service->expireElapsed())->toBe($alreadyExpired + 1)
        ->and(app(ReservationRepository::class)->find($reservation->id)->status)->toBe('released')
        ->and(app(ArtworkRepository::class)->find($artwork->id)->status)->toBe('available');
});

it('makes a guest claim idempotent without allowing transfer', function () {
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-CLAIM',
        'title' => 'Claimed Work',
        'medium' => 'Watercolour',
        'dimensions' => '10 × 10 cm',
        'completion_date' => now(),
        'status' => 'sold',
    ]);
    $entitlement = app(EntitlementRepository::class)->create([
        'artwork_id' => $artwork->id,
        'order_id' => 3001,
        'order_reference' => '3001',
        'guest_email' => 'buyer@example.test',
        'status' => 'active',
    ]);
    $service = app(ClaimService::class);
    $token = $service->issue($entitlement->id);

    expect($service->claim($token, 7001)->customer_id)->toBe(7001)
        ->and($service->claim($token, 7001)->customer_id)->toBe(7001);
    expect(fn () => $service->claim($token, 7002))->toThrow(DomainException::class);
});

it('rejects an expired guest claim', function () {
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-OLD-CLAIM',
        'title' => 'Old Claim Work',
        'medium' => 'Graphite',
        'dimensions' => '10 × 10 cm',
        'completion_date' => now(),
        'status' => 'sold',
    ]);
    $entitlement = app(EntitlementRepository::class)->create([
        'artwork_id' => $artwork->id,
        'order_id' => 3002,
        'order_reference' => '3002',
        'guest_email' => 'old@example.test',
        'status' => 'active',
    ]);
    $service = app(ClaimService::class);
    $token = $service->issue($entitlement->id);
    ClaimToken::where('token_hash', hash('sha256', $token))->update(['expires_at' => now()->subMinute()]);

    expect(fn () => $service->claim($token, 7003))->toThrow(DomainException::class);
});

it('allows only one finalisation of an original', function () {
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-FINAL',
        'title' => 'Final Work',
        'medium' => 'Graphite',
        'dimensions' => '10 × 10 cm',
        'completion_date' => now(),
        'status' => 'available',
    ]);
    $service = app(ReservationService::class);
    $service->reserve($artwork->id, 4001);
    $service->markSold($artwork->id, 4001);

    expect(app(ArtworkRepository::class)->find($artwork->id)->status)->toBe('sold');
    expect(fn () => $service->markSold($artwork->id, 4002))->toThrow(DomainException::class);
});
