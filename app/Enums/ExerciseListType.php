<?php

namespace App\Enums;

/** The editable lists exercises are grouped by (decisions C39, C40). */
enum ExerciseListType: string
{
    case Category = 'category';
    case MuscleGroup = 'muscle_group';
    case Equipment = 'equipment';

    public function label(): string
    {
        return match ($this) {
            self::Category => 'Category',
            self::MuscleGroup => 'Muscle group',
            self::Equipment => 'Equipment',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::Category => 'Categories',
            self::MuscleGroup => 'Muscle groups',
            self::Equipment => 'Equipment',
        };
    }

    /** The exercises column that points at entries of this list. */
    public function exerciseColumn(): string
    {
        return match ($this) {
            self::Category => 'category_id',
            self::MuscleGroup => 'muscle_group_id',
            self::Equipment => 'equipment_id',
        };
    }
}
