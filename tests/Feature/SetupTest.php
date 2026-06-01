<?php

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;

test('migrations run cleanly', function () {
    $result = Process::path(base_path())->run('php artisan migrate:fresh --force --env=testing');

    expect($result->successful())->toBeTrue();
});

test('package tables and columns exist after migration', function () {
    expect(Schema::hasTable('media'))->toBeTrue();
    expect(Schema::hasTable('subscriptions'))->toBeTrue();
    expect(Schema::hasColumn('users', 'stripe_id'))->toBeTrue();
});
