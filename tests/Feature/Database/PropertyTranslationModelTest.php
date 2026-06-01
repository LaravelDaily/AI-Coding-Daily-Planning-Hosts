<?php

use App\Models\Property;
use App\Models\PropertyTranslation;
use Illuminate\Database\QueryException;

test('property and locale combination is unique', function () {
    $property = Property::factory()->create();
    PropertyTranslation::factory()->for($property)->create(['locale' => 'en']);

    expect(fn () => PropertyTranslation::factory()->for($property)->create(['locale' => 'en']))
        ->toThrow(QueryException::class);
});

test('new translation has expected defaults', function () {
    $translation = PropertyTranslation::factory()->create();

    expect($translation->source_stale)->toBeFalse();
    expect($translation->manually_edited_at)->toBeNull();
});

test('translation belongs to property', function () {
    $property = Property::factory()->create();
    $translation = PropertyTranslation::factory()->for($property)->create();

    expect($translation->property->is($property))->toBeTrue();
});
