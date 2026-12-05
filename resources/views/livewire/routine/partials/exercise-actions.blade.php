{{-- Routine exercise actions (move, edit, remove), shared by the table and the phone cards. Expects $row and $loop. --}}
<button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move up" aria-label="Move {{ $row->exercise->name }} up"
        wire:click="moveExercise({{ $row->id }}, -1)" @disabled($loop->first)>
  <span class="tf-icons bx bx-chevron-up"></span>
</button>
<button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move down" aria-label="Move {{ $row->exercise->name }} down"
        wire:click="moveExercise({{ $row->id }}, 1)" @disabled($loop->last)>
  <span class="tf-icons bx bx-chevron-down"></span>
</button>
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#routineExerciseModal"
        wire:click="openExerciseModal({{ $row->id }})">Edit</button>
<button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeExercise({{ $row->id }})"
        wire:confirm="Remove {{ $row->exercise->name }} from this routine?">Remove</button>
