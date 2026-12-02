<?php

namespace App\Livewire\Client;

use App\Livewire\Forms\ClientForm;
use App\Models\Client;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Used for both "Add Client" (/clients/create) and "Edit Client" (/clients/{id}/edit).
 */
class Create extends Component
{
  use AuthorizesRequests;

  /** The client being edited, or null when adding. Cannot be changed from the browser. */
  #[Locked]
  public ?int $clientId = null;

  public ClientForm $form;

  public array $majorBodyParts = ['Arms', 'Back', 'Chest', 'Core', 'Glutes', 'Legs', 'Shoulders'];

  public array $parishes = [
    'Clarendon', 'Hanover', 'Kingston', 'Manchester', 'Portland', 'St. Andrew', 'St. Ann',
    'St. Catherine', 'St. Elizabeth', 'St. James', 'St. Mary', 'St. Thomas', 'Trelawny', 'Westmoreland',
  ];

  public function mount(Client $client): void
  {
    $this->authorizeSave($client);

    $this->clientId = $client->exists ? $client->id : null;
    $this->form->setClient($client);
  }

  public function render()
  {
    return view('livewire.client.create')->extends('layouts.app');
  }

  /** Validate each field as soon as the user leaves it. */
  public function updated(string $property): void
  {
    if (str_starts_with($property, 'form.')) {
      $this->form->validateOnly(substr($property, strlen('form.')));
    }
  }

  public function save()
  {
    $client = $this->clientId ? Client::findOrFail($this->clientId) : new Client();

    $this->authorizeSave($client);

    $client = $this->form->save($client);

    session()->flash('success', 'Client information stored successfully');

    return redirect()->route('clients.show', ['client' => $client->id]);
  }

  private function authorizeSave(Client $client): void
  {
    if ($client->exists) {
      $this->authorize('update', $client);
    } else {
      $this->authorize('create', Client::class);
    }
  }
}
