<?php

use App\Models\Code;
use App\Models\Property;
use Illuminate\Database\QueryException;

test('a code can be created unclaimed', function () {
    $code = Code::factory()->unclaimed()->create();

    expect($code->property_id)->toBeNull();
    expect($code->activated_at)->toBeNull();
});

test('slug is unique', function () {
    Code::factory()->create(['slug' => 'abc123slug01']);

    expect(fn () => Code::factory()->create(['slug' => 'abc123slug01']))
        ->toThrow(QueryException::class);
});

test('activation code is unique', function () {
    Code::factory()->create(['activation_code' => 'UNIQUE01']);

    expect(fn () => Code::factory()->create(['activation_code' => 'UNIQUE01']))
        ->toThrow(QueryException::class);
});

test('unclaimed and claimed scopes return the right rows', function () {
    $unclaimedCode = Code::factory()->unclaimed()->create();
    $claimedCode = Code::factory()->claimed()->create();

    expect(Code::unclaimed()->pluck('id'))->toContain($unclaimedCode->id);
    expect(Code::unclaimed()->pluck('id'))->not->toContain($claimedCode->id);
    expect(Code::claimed()->pluck('id'))->toContain($claimedCode->id);
    expect(Code::claimed()->pluck('id'))->not->toContain($unclaimedCode->id);
});

test('code property relationship resolves when claimed', function () {
    $property = Property::factory()->create();
    $code = Code::factory()->create([
        'property_id' => $property->id,
        'activated_at' => now(),
    ]);

    expect($code->property->is($property))->toBeTrue();
});
