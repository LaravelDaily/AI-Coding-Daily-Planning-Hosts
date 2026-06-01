<?php

namespace App\Models;

use Database\Factories\PoiTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['point_of_interest_id', 'locale', 'note', 'manually_edited_at', 'source_stale'])]
class PoiTranslation extends Model
{
    /** @use HasFactory<PoiTranslationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'manually_edited_at' => 'datetime',
            'source_stale' => 'boolean',
        ];
    }

    public function pointOfInterest(): BelongsTo
    {
        return $this->belongsTo(PointOfInterest::class);
    }
}
