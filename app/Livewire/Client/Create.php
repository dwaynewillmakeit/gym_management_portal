<?php

namespace App\Livewire\Client;

use App\Livewire\Forms\ClientForm;
use App\Models\Client;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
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

  /** The open step (1, 2 or 3). Only changes what is shown; Save always validates everything. */
  public int $step = 1;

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

  /** Steps shown (C91): Contact & Address, Measurements (adding only), Training Goals. */
  public function steps(): array
  {
    return $this->clientId ? [1, 3] : [1, 2, 3];
  }

  /** "Next": check the current step, then move on. */
  public function next(): void
  {
    $this->goToStep($this->neighbour(1));
  }

  public function back(): void
  {
    $this->step = $this->neighbour(-1);
  }

  /** Earlier steps open freely; later ones only once the steps in between are valid. */
  public function goToStep(int $step): void
  {
    $steps = $this->steps();
    if (! in_array($step, $steps, true)) {
      return;
    }
    foreach ($steps as $s) {
      if ($s >= $step) {
        break;
      }
      if ($s >= $this->step) {
        $this->step = $s;
        $this->form->validateStep($s);
      }
    }
    $this->step = $step;
  }

  public function save()
  {
    $client = $this->clientId ? Client::findOrFail($this->clientId) : new Client();

    $this->authorizeSave($client);

    try {
      $client = $this->form->save($client);
    } catch (ValidationException $e) {
      // Open the first step that has an error.
      $this->step = collect(array_keys($e->errors()))->map(fn ($k) => ClientForm::stepForError($k))->min() ?? $this->step;
      throw $e;
    }

    session()->flash('success', 'Client information stored successfully');

    return redirect()->route('clients.show', ['client' => $client->id]);
  }

  private function neighbour(int $direction): int
  {
    $steps = $this->steps();
    $index = array_search($this->step, $steps, true);
    $index = $index === false ? 0 : max(0, min(count($steps) - 1, $index + $direction));

    return $steps[$index];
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
