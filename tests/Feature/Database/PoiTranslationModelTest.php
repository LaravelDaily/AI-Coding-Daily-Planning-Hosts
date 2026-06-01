<?php

use App\Models\PointOfInterest;
use App\Models\PoiTranslation;
use Illuminate\Database\QueryException;

test('poi and locale combination is unique', function () {
    $poi = PointOfInterest::factory()->create();
    PoiTranslation::factory()->for($poi)->create(['locale' => 'en']);

    expect(fn () => PoiTranslation::factory()->for($poi)->create(['locale' => 'en']))
        ->toThrow(QueryException::class);
});

test('translation belongs to poi', function () {
    $poi = PointOfInterest::factory()->create();
    $translation = PoiTranslation::factory()->for($poi)->create();

    expect($translation->pointOfInterest->is($poi))->toBeTrue();
});
