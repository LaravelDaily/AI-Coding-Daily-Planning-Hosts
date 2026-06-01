<?php

use App\Models\Code;
use App\Models\PointOfInterest;
use App\Models\Property;
use App\Models\PropertyTranslation;
use App\Models\User;

test('a property belongs to a user and exposes relationships', function () {
    $user = User::factory()->create();
    $property = Property::factory()->for($user)->create();
    $translation = PropertyTranslation::factory()->for($property)->create();
    $poi = PointOfInterest::factory()->for($property)->create();
    $code = Code::factory()->for($property)->create();

    expect($property->user->is($user))->toBeTrue();
    expect($property->translations->contains($translation))->toBeTrue();
    expect($property->pointsOfInterest->contains($poi))->toBeTrue();
    expect($property->code->is($code))->toBeTrue();
});

test('soft delete works', function () {
    $property = Property::factory()->create();

    $property->delete();

    expect($property->trashed())->toBeTrue();
    expect(Property::withTrashed()->find($property->id))->not->toBeNull();
});

test('new property has expected defaults', function () {
    $property = Property::factory()->create([
        'status' => 'active',
        'on_free_tier' => true,
        'total_scans' => 0,
    ]);

    expect($property->status)->toBe('active');
    expect($property->on_free_tier)->toBeTrue();
    expect($property->total_scans)->toBe(0);
});
