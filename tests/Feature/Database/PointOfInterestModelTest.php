<?php

use App\Models\PointOfInterest;
use App\Models\PoiTranslation;
use App\Models\Property;

test('poi belongs to a property and has translations', function () {
    $property = Property::factory()->create();
    $poi = PointOfInterest::factory()->for($property)->create();
    $translation = PoiTranslation::factory()->for($poi)->create();

    expect($poi->property->is($property))->toBeTrue();
    expect($poi->translations->contains($translation))->toBeTrue();
});

test('ordered scope returns pois by sort order ascending', function () {
    $property = Property::factory()->create();

    $second = PointOfInterest::factory()->for($property)->create(['sort_order' => 2]);
    $first = PointOfInterest::factory()->for($property)->create(['sort_order' => 1]);
    $third = PointOfInterest::factory()->for($property)->create(['sort_order' => 3]);

    $orderedIds = PointOfInterest::withoutGlobalScopes()
        ->where('property_id', $property->id)
        ->ordered()
        ->pluck('id')
        ->all();

    expect($orderedIds)->toBe([$first->id, $second->id, $third->id]);
});
