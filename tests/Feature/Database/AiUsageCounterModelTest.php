<?php

use App\Models\AiUsageCounter;
use App\Models\User;
use Illuminate\Database\QueryException;

test('for current period creates and reuses the same row', function () {
    $user = User::factory()->create();

    $first = AiUsageCounter::forCurrentPeriod($user);
    $second = AiUsageCounter::forCurrentPeriod($user);

    expect($second->is($first))->toBeTrue();
    expect(AiUsageCounter::query()->where('user_id', $user->id)->count())->toBe(1);
    expect($first->period)->toBe(now()->format('Y-m'));
});

test('user and period combination is unique', function () {
    $user = User::factory()->create();
    AiUsageCounter::factory()->for($user)->create(['period' => '2026-01']);

    expect(fn () => AiUsageCounter::factory()->for($user)->create(['period' => '2026-01']))
        ->toThrow(QueryException::class);
});
