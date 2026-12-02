<?php

namespace App\Http\Livewire\Client;

use App\Models\Client;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/**
 * Used for both "Add Client" (/clients/create) and "Edit Client" (/clients/{id}/edit).
 */
class Create extends Component
{
  use AuthorizesRequests;

  protected $listeners = ['resetComponent'];

  public Client $client;

  public string $startDate = '';

  public array $targetAreas = [];

  public array $majorBodyParts = [];

  public array $parishes = [];

  protected array $rules = [
    'client.name' => 'required|min:6',
    'client.email' => 'required|email|unique:App\Models\Client,email',
    'client.start_date' => 'required|date',
    'client.telephone' => 'required',
    'client.dob' => 'required|date',
    'client.emergency_contact_number' => 'required',
    'client.emergency_contact_name' => 'required',
    'client.street' => 'required',
    'client.town' => 'required',
    'client.parish' => 'required',
    'client.is_on_diet_plan' => 'required',
    'client.diet_plan_description' => 'required_if:client.is_on_diet_plan,1',
    'client.body_type' => 'required',
    'client.bmi' => 'required',
    'client.bone' => 'required',
    'client.muscle' => 'required',
    'client.fat' => 'required',
    'client.water' => 'required',
    'client.workout_plan' => 'required',
    'client.personal_training' => 'nullable',
    'targetAreas' => 'required',
  ];

  protected array $messages = [
    'client.diet_plan_description.required_if' => 'The diet plan description field must be completed if the client is on a diet plan',
    'targetAreas.required' => "Please select at least one target area"
  ];

  public function mount(Client $client): void
  {
    $this->authorizeSave($client);

    $this->client = $client;

    if ($this->client->body_type == null) {
      $this->client->body_type = 'endomorph';
    }

    $this->startDate = date('Y-m-d');

    if (! $this->client->exists && ! $this->client->start_date) {
      $this->client->start_date = $this->startDate;
    }

    $this->targetAreas = $client->target_areas
      ? array_map('trim', explode(",", $client->target_areas))
      : [];

    $this->parishes = [
      'Clarendon',
      'Hanover',
      'Kingston',
      'Manchester',
      'Portland',
      'St. Andrew',
      'St. Ann',
      'St. Catherine',
      'St. Elizabeth',
      'St. James',
      'St. Mary',
      'St. Thomas',
      'Trelawny',
      'Westmoreland'
    ];

    sort($this->parishes);

    $this->majorBodyParts = [
      'Arms',
      "Back",
      "Chest",
      "Core",
      "Glutes",
      "Legs",
      "Shoulders"
    ];
  }

  public function render()
  {
    return view('livewire.client.create')->extends("layouts.app");
  }

  public function updated($propertyName)
  {
    $this->validateOnly($propertyName);
  }

  public function save()
  {
    $this->authorizeSave($this->client);

    $this->rules['client.email'] .= ',' . $this->client->id;

    $this->validate();

    $this->client->target_areas = implode(",", $this->targetAreas);

    // Optional in the form but NOT NULL in the database.
    $this->client->personal_training = $this->client->personal_training ?? '';

    // created_by / updated_by are filled in by HasAuditColumns.
    $this->client->save();

    session()->flash("success", "Client information stored successfully");

    return redirect()->route('clients.show', ['client' => $this->client->id]);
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
