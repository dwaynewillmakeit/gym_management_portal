<?php

namespace App\Livewire\Forms;

use App\Models\Client;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Fields of the Add / Edit Client form.
 *
 * The record being edited is identified by the component's locked $clientId,
 * so the browser can only change these field values, never which client
 * is saved.
 */
class ClientForm extends Form
{
  /** Columns copied straight from the form to the clients table. */
  public const FIELDS = [
    'name', 'start_date', 'telephone', 'dob', 'email',
    'emergency_contact_number', 'emergency_contact_name',
    'street', 'town', 'parish',
    'is_on_diet_plan', 'diet_plan_description',
    'bmi', 'bone', 'muscle', 'fat', 'water',
    'body_type', 'workout_plan', 'personal_training',
  ];

  public string $name = '';
  public string $start_date = '';
  public string $telephone = '';
  public string $dob = '';
  public string $email = '';
  public string $emergency_contact_number = '';
  public string $emergency_contact_name = '';
  public string $street = '';
  public string $town = '';
  public string $parish = '';
  public string $is_on_diet_plan = '';
  public string $diet_plan_description = '';
  public string $bmi = '';
  public string $bone = '';
  public string $muscle = '';
  public string $fat = '';
  public string $water = '';
  public string $body_type = 'endomorph';
  public string $workout_plan = '';
  public string $personal_training = '';
  public array $target_areas = [];

  public function setClient(Client $client): void
  {
    foreach (self::FIELDS as $field) {
      $value = $client->getAttribute($field);
      $this->{$field} = $value === null ? '' : (string) $value;
    }

    if (is_bool($client->getAttribute('is_on_diet_plan')) || $client->exists) {
      $this->is_on_diet_plan = $client->is_on_diet_plan ? '1' : '0';
    }

    if ($this->body_type === '') {
      $this->body_type = 'endomorph';
    }

    if (! $client->exists && $this->start_date === '') {
      $this->start_date = now()->format('Y-m-d');
    }

    $this->target_areas = $client->target_areas
      ? array_map('trim', explode(',', $client->target_areas))
      : [];
  }

  protected function rules(): array
  {
    $clientId = $this->getComponent()->clientId;

    return [
      'name' => 'required|min:6',
      'email' => ['required', 'email', Rule::unique('clients', 'email')->ignore($clientId)],
      'start_date' => 'required|date',
      'telephone' => 'required',
      'dob' => 'required|date',
      'emergency_contact_number' => 'required',
      'emergency_contact_name' => 'required',
      'street' => 'required',
      'town' => 'required',
      'parish' => 'required',
      'is_on_diet_plan' => 'required|in:0,1',
      'diet_plan_description' => 'required_if:is_on_diet_plan,1',
      'body_type' => 'required',
      'bmi' => 'required',
      'bone' => 'required',
      'muscle' => 'required',
      'fat' => 'required',
      'water' => 'required',
      'workout_plan' => 'required',
      'personal_training' => 'nullable',
      'target_areas' => 'required|array',
    ];
  }

  protected function messages(): array
  {
    return [
      'diet_plan_description.required_if' => 'The diet plan description field must be completed if the client is on a diet plan',
      'target_areas.required' => 'Please select at least one target area',
    ];
  }

  /**
   * Validate and write the form onto $client. Authorization is the caller's job.
   */
  public function save(Client $client): Client
  {
    $this->validate();

    $client->forceFill($this->only(self::FIELDS));
    $client->is_on_diet_plan = $this->is_on_diet_plan === '1';
    $client->diet_plan_description = $this->diet_plan_description !== '' ? $this->diet_plan_description : null;
    $client->target_areas = implode(',', $this->target_areas);

    // created_by / updated_by are filled in by HasAuditColumns.
    $client->save();

    return $client;
  }
}
