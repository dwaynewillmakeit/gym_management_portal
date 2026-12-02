<?php

namespace App\Http\Livewire\Client;

use App\Models\Client;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class Show extends Component
{
  use AuthorizesRequests;

  public Client $client;

  public function mount(Client $client): void
  {
    $this->authorize('view', $client);

    $this->client = $client;
  }

  public function render()
  {
    return view('livewire.client.show')->extends("layouts.app");
  }
}
