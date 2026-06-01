<?php

use App\Models\Code;
use App\Models\Property;
use App\Models\PropertyTranslation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('user properties returns only that users properties', function () {
    $hostA = User::factory()->create();
    $hostB = User::factory()->create();

    $propertyA = Property::factory()->for($hostA)->create();
    Property::factory()->for($hostB)->create();

    expect($hostA->properties->pluck('id'))->toContain($propertyA->id);
    expect($hostA->properties)->toHaveCount(1);
});

test('seeder produces demo data', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBeGreaterThanOrEqual(1);
    expect(Property::query()->where('status', 'active')->count())->toBeGreaterThanOrEqual(1);
    expect(PropertyTranslation::query()->where('locale', 'en')->count())->toBeGreaterThanOrEqual(1);
    expect(Code::query()->unclaimed()->count())->toBeGreaterThanOrEqual(1);
});
