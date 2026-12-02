<?php

namespace App\Livewire\Client;

use App\Models\Client;
use App\Models\ClientNote;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dated notes log on the client profile (decisions C28). Notes are always
 * loaded through $this->client; note bodies are only rendered for users who
 * may view them (view data, never public properties).
 */
class Notes extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public Client $client;

  /** Text of a new note. */
  public string $body = '';

  /** The note being edited inline, or null. */
  #[Locked]
  public ?int $editingId = null;

  public string $editBody = '';

  public function mount(Client $client): void
  {
    $this->client = $client;
  }

  public function render()
  {
    $canView = auth()->user()->can('viewAny', ClientNote::class);

    return view('livewire.client.notes', [
      'canView' => $canView,
      'notes' => $canView
        ? $this->client->notes()->with(['creator:id,name', 'updater:id,name'])->latest()->latest('id')
          ->paginate(5, ['*'], 'notePage')
        : null,
    ]);
  }

  public function add(): void
  {
    $this->authorize('create', ClientNote::class);
    $this->validate(['body' => 'required|string|max:' . ClientNote::MAX_LENGTH], [], ['body' => 'note']);

    $note = new ClientNote();
    $note->forceFill(['client_id' => $this->client->id, 'body' => trim($this->body)])->save();

    $this->reset('body');
    $this->resetPage('notePage');
    session()->flash('note-status', 'Note added.');
  }

  public function edit($noteId): void
  {
    $note = $this->findNote($noteId);
    $this->authorize('update', $note);

    $this->resetValidation();
    $this->editingId = $note->id;
    $this->editBody = $note->body;
  }

  public function cancelEdit(): void
  {
    $this->reset('editingId', 'editBody');
  }

  public function update(): void
  {
    $note = $this->findNote($this->editingId ?? 0);
    $this->authorize('update', $note);
    $this->validate(['editBody' => 'required|string|max:' . ClientNote::MAX_LENGTH], [], ['editBody' => 'note']);

    $note->forceFill(['body' => trim($this->editBody)])->save();

    $this->reset('editingId', 'editBody');
    session()->flash('note-status', 'Note updated.');
  }

  public function delete($noteId): void
  {
    $note = $this->findNote($noteId);
    $this->authorize('delete', $note);

    $note->delete(); // soft delete, deleted_by recorded

    if ($this->editingId === $note->id) {
      $this->reset('editingId', 'editBody');
    }
    session()->flash('note-status', 'Note deleted.');
  }

  private function findNote($id): ClientNote
  {
    return $this->client->notes()->findOrFail((int) $id);
  }
}
