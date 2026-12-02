<?php

namespace App\Models;

use App\Enums\ExerciseListType;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** An entry in one of the exercise lists (C39, C40). Deactivated, never deleted. */
class ExerciseListItem extends Model
{
    use HasFactory, HasAuditColumns;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'type' => ExerciseListType::class,
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOfType(Builder $q, ExerciseListType $type): Builder
    {
        return $q->where('type', $type->value);
    }
}
