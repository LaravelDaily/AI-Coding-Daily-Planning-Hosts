<?php

namespace App\Models;

use Database\Factories\CodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['slug', 'activation_code', 'property_id', 'activated_at'])]
class Code extends Model
{
    /** @use HasFactory<CodeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function scopeUnclaimed(Builder $query): Builder
    {
        return $query->whereNull('property_id');
    }

    public function scopeClaimed(Builder $query): Builder
    {
        return $query->whereNotNull('property_id');
    }
}
