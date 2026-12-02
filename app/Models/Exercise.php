<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A catalogue exercise (MVP 06). Deactivated, never deleted. */
class Exercise extends Model
{
    use HasFactory, HasAuditColumns;

    /** What can be recorded for an exercise (C38): column => label. */
    public const MEASURES = [
        'tracks_reps' => 'Reps',
        'tracks_weight' => 'Weight',
        'tracks_duration' => 'Duration',
        'tracks_distance' => 'Distance',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'tracks_reps' => 'boolean',
            'tracks_weight' => 'boolean',
            'tracks_duration' => 'boolean',
            'tracks_distance' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExerciseListItem::class, 'category_id');
    }

    public function muscleGroup(): BelongsTo
    {
        return $this->belongsTo(ExerciseListItem::class, 'muscle_group_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(ExerciseListItem::class, 'equipment_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Labels of what is recorded, e.g. ['Reps', 'Weight']. */
    public function measureLabels(): array
    {
        return array_values(array_filter(
            self::MEASURES,
            fn ($column) => (bool) $this->{$column},
            ARRAY_FILTER_USE_KEY
        ));
    }
}
