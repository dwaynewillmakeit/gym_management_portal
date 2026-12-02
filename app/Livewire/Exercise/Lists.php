<?php

namespace App\Livewire\Exercise;

use App\Enums\ExerciseListType;
use App\Models\Exercise;
use App\Models\ExerciseListItem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Categories, muscle groups and equipment (decisions C40): add, rename,
 * activate/deactivate. Never deleted; an entry's list is fixed once created.
 */
class Lists extends Component
{
  use AuthorizesRequests;

  /** The entry open in the modal, or null when adding. */
  #[Locked]
  public ?int $itemId = null;

  /** List of the entry being added (fixed when editing). */
  #[Locked]
  public string $itemType = 'category';

  public string $name = '';

  public function mount(): void
  {
    $this->authorize('manageLists', Exercise::class);
  }

  public function render()
  {
    $items = ExerciseListItem::orderByDesc('is_active')->orderBy('name')->get()->groupBy(fn ($i) => $i->type->value);

    // Usage counts per entry, one query per list.
    $usage = [];
    foreach (ExerciseListType::cases() as $type) {
      $column = $type->exerciseColumn();
      $usage[$type->value] = Exercise::whereNotNull($column)->groupBy($column)
        ->selectRaw("{$column} as item_id, count(*) as total")->pluck('total', 'item_id')->all();
    }

    return view('livewire.exercise.lists', [
      'types' => ExerciseListType::cases(),
      'items' => $items,
      'usage' => $usage,
      'modalType' => ExerciseListType::from($this->itemType),
    ])->extends('layouts.app');
  }

  public function openAddEditModal($id = null, $type = null): void
  {
    $this->authorize('manageLists', Exercise::class);
    $this->resetValidation();

    if ($id) {
      $item = ExerciseListItem::findOrFail($id);
      $this->itemId = $item->id;
      $this->itemType = $item->type->value;
      $this->name = $item->name;
    } else {
      $this->itemId = null;
      $this->itemType = ExerciseListType::tryFrom((string) $type)?->value ?? ExerciseListType::Category->value;
      $this->name = '';
    }
  }

  public function save()
  {
    $this->authorize('manageLists', Exercise::class);

    $item = $this->itemId ? ExerciseListItem::findOrFail($this->itemId) : new ExerciseListItem();
    $type = $item->exists ? $item->type : ExerciseListType::from($this->itemType);

    $this->name = trim($this->name);
    $this->validate([
      'name' => ['required', 'string', 'min:2', 'max:100',
        Rule::unique('exercise_list_items', 'name')->where('type', $type->value)->ignore($item->id)],
    ], ['name.unique' => "There is already an entry with this name in {$type->pluralLabel()}."]);

    $item->forceFill(['type' => $type, 'name' => $this->name])->save();

    session()->flash('success', "{$type->label()} saved.");

    return redirect()->route('exercises.lists');
  }

  public function setActive($id, bool $active)
  {
    $this->authorize('manageLists', Exercise::class);

    $item = ExerciseListItem::findOrFail($id);
    $item->is_active = $active;
    $item->save();

    session()->flash('success', $active
      ? "{$item->name} is active again."
      : "{$item->name} is inactive. Exercises that use it keep it; it can no longer be chosen.");

    return redirect()->route('exercises.lists');
  }
}
