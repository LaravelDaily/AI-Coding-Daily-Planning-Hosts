<?php

namespace App\Models;

use Database\Factories\AiUsageCounterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'period', 'assist_count', 'translation_count'])]
class AiUsageCounter extends Model
{
    /** @use HasFactory<AiUsageCounterFactory> */
    use HasFactory;

    public static function forCurrentPeriod(User $user): self
    {
        return self::query()->firstOrCreate([
            'user_id' => $user->id,
            'period' => now()->format('Y-m'),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
