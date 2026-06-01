<?php

namespace App\Models;

use Database\Factories\PointOfInterestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['property_id', 'category', 'name', 'address', 'latitude', 'longitude', 'sort_order'])]
class PointOfInterest extends Model
{
    /** @use HasFactory<PointOfInterestFactory> */
    use HasFactory;

    protected $table = 'points_of_interest';

    protected static function booted(): void
    {
        static::addGlobalScope('ordered', function (Builder $builder): void {
            $builder->orderBy('sort_order');
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PoiTranslation::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }
}
