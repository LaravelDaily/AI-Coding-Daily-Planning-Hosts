<?php

namespace App\Models;

use Database\Factories\PropertyTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['property_id', 'locale', 'house_rules', 'checkin_instructions', 'local_tips', 'description', 'manually_edited_at', 'source_stale'])]
class PropertyTranslation extends Model
{
    /** @use HasFactory<PropertyTranslationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'manually_edited_at' => 'datetime',
            'source_stale' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function scopeForLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }
}
