<div class="mb-4">
  <div class="card">
    <h5 class="card-header">Notes</h5>

    @if(! $canView)
      <h5 class="text-center text-secondary m-5">You don't have permission to view client notes</h5>
    @else
      <div class="card-body">
        @if(session('note-status'))
          <div class="alert alert-success py-2">{{ session('note-status') }}</div>
        @endif

        @can('create', App\Models\ClientNote::class)
          <form wire:submit="add" class="mb-4">
            <label for="new-note" class="form-label">Add a note</label>
            <textarea id="new-note" class="form-control" rows="2" maxlength="{{ App\Models\ClientNote::MAX_LENGTH }}"
                      wire:model="body" placeholder="e.g. Knee injury: avoid deep squats"></textarea>
            @error('body') <span class="text-danger">{{ $message }}</span> @enderror
            <div class="text-end mt-2">
              <button type="submit" class="btn btn-sm btn-secondary" wire:loading.attr="disabled" wire:target="add">
                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="add"></span>
                Add Note
              </button>
            </div>
          </form>
        @endcan

        <ul class="list-unstyled mb-0">
          @forelse($notes as $note)
            <li class="border-bottom pb-3 mb-3" wire:key="note-{{ $note->id }}">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <small class="text-muted">
                  {{ $note->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y g:i A') }}
                  · {{ $note->creator?->name ?? '—' }}
                  @if($note->updated_by)
                    · edited{{ $note->updater && $note->updated_by !== $note->created_by ? ' by '.$note->updater->name : '' }}
                  @endif
                </small>
                <div class="text-nowrap">
                  @can('update', $note)
                    @if($editingId !== $note->id)
                      <button type="button" class="btn btn-sm btn-text-secondary p-0 me-2" wire:click="edit({{ $note->id }})">Edit</button>
                    @endif
                  @endcan
                  @can('delete', $note)
                    <button type="button" class="btn btn-sm btn-text-danger p-0" wire:click="delete({{ $note->id }})"
                            wire:confirm="Delete this note?">Delete</button>
                  @endcan
                </div>
              </div>

              @if($editingId === $note->id)
                <form wire:submit="update" class="mt-2">
                  <textarea class="form-control" rows="2" maxlength="{{ App\Models\ClientNote::MAX_LENGTH }}" wire:model="editBody"
                            aria-label="Edit note"></textarea>
                  @error('editBody') <span class="text-danger">{{ $message }}</span> @enderror
                  <div class="text-end mt-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="cancelEdit">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="update">Save</button>
                  </div>
                </form>
              @else
                <p class="mb-0 mt-1" style="white-space: pre-line">{{ $note->body }}</p>
              @endif
            </li>
          @empty
            <li class="text-center text-muted py-3">No notes yet.</li>
          @endforelse
        </ul>
        {{ $notes->links() }}
      </div>
    @endif
  </div>
</div>
