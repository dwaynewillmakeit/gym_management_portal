<?php

namespace App\Livewire\Client;

use App\Enums\ClientStatus;
use App\Models\Client;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Show extends Component
{
  use AuthorizesRequests;

  public Client $client;

  /** Optional reason typed in the Deactivate modal. */
  public string $inactiveReason = '';

  public function mount(Client $client): void
  {
    $this->authorize('view', $client);

    $this->client = $client;
  }

  public function render()
  {
    return view('livewire.client.show')->extends("layouts.app");
  }

  /** Mark the client Inactive (decisions C27). History and memberships are untouched. */
  public function deactivate()
  {
    $this->authorize('update', $this->client);
    $this->validate(['inactiveReason' => 'nullable|string|max:255']);

    return $this->changeStatus(ClientStatus::Inactive, trim($this->inactiveReason) ?: null, 'Client marked as inactive.');
  }

  public function reactivate()
  {
    $this->authorize('update', $this->client);

    return $this->changeStatus(ClientStatus::Active, null, 'Client reactivated.');
  }

  private function changeStatus(ClientStatus $status, ?string $reason, string $message)
  {
    DB::transaction(function () use ($status, $reason) {
      $client = Client::whereKey($this->client->id)->lockForUpdate()->firstOrFail();
      if ($client->status === $status) {
        return; // already in that state (double click / second tab): nothing to record
      }
      $client->forceFill([
        'status' => $status,
        'status_changed_at' => now(),
        'status_changed_by' => auth()->id(),
        'inactive_reason' => $reason,
      ])->save();
    });

    session()->flash('success', $message);

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }
}
