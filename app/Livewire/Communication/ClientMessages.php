<?php

namespace App\Livewire\Communication;

use App\Models\Client;
use App\Models\ClientMessage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Message history card on the client profile (MVP 14, R53), with the
 * "Message" button. Renders nothing without "view client messages".
 */
class ClientMessages extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  #[Locked]
  public int $clientId;

  public function mount(Client $client): void
  {
    $this->clientId = $client->id;
  }

  #[On('client-message-logged')]
  public function refreshList(): void
  {
    // Re-render after a WhatsApp link was logged by the compose modal.
  }

  public function render()
  {
    $client = Client::findOrFail($this->clientId);
    $canView = auth()->user()->can('viewForClient', [ClientMessage::class, $client]);

    return view('livewire.communication.client-messages', [
      'client' => $client,
      'canView' => $canView,
      'canSend' => auth()->user()->can('send', [ClientMessage::class, $client, 'message']),
      'messages' => $canView
        ? $client->messages()->with('creator:id,name')->latest()->latest('id')->paginate(5, ['*'], 'messagePage')
        : null,
    ]);
  }
}
