<?php

namespace App\Actions\Routines;

use App\Models\Routine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves and removes routine exercises (C44, R35), keeping positions 1..n.
 * Permission is checked by the caller.
 */
class RoutineOrder
{
    /** Locks the routine row; inactive routines can't be changed (R35). */
    public static function lockEditable(Routine $routine): Routine
    {
        $routine = Routine::whereKey($routine->id)->lockForUpdate()->firstOrFail();

        if (! $routine->is_active) {
            throw ValidationException::withMessages(['routine' => 'Reactivate this routine before changing it.']);
        }

        return $routine;
    }

    /** $direction: -1 moves up, 1 moves down. */
    public function move(Routine $routine, int $rowId, int $direction): void
    {
        DB::transaction(function () use ($routine, $rowId, $direction) {
            $routine = self::lockEditable($routine);
            $ids = $routine->exercises()->pluck('id')->all();
            $index = array_search($rowId, $ids, true);
            if ($index === false) {
                abort(404);
            }

            $target = $index + ($direction < 0 ? -1 : 1);
            if ($target >= 0 && $target < count($ids)) {
                [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
            }

            $this->renumber($routine, $ids);
        });
    }

    /** Soft-deletes the row and renumbers the rest. */
    public function remove(Routine $routine, int $rowId): void
    {
        DB::transaction(function () use ($routine, $rowId) {
            $routine = self::lockEditable($routine);
            $routine->exercises()->findOrFail($rowId)->delete();

            $this->renumber($routine, $routine->exercises()->pluck('id')->all());
        });
    }

    private function renumber(Routine $routine, array $ids): void
    {
        foreach (array_values($ids) as $i => $id) {
            $routine->exercises()->whereKey($id)->update(['position' => $i + 1]);
        }
        $routine->touch();
    }
}
