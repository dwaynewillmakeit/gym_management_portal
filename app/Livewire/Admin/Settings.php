<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Support\Settings\GymSettings;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Gym settings (MVP 16, C82, R57): gym details and payment methods. Payment
 * method keys never travel to the browser: rows are matched to the saved
 * methods by position, rows after them are new.
 */
class Settings extends Component
{
  use AuthorizesRequests;

  public string $name = '';
  public string $address = '';
  public string $phone = '';
  public string $email = '';

  /** @var list<array{label: string, active: bool}> */
  public array $methods = [];

  public function mount(): void
  {
    $this->authorize('update', Setting::class);
    $this->fillFromSettings();
  }

  public function saveDetails()
  {
    $this->authorize('update', Setting::class);

    $data = $this->validate([
      'name' => ['required', 'string', 'max:150'],
      'address' => ['nullable', 'string', 'max:255'],
      'phone' => ['nullable', 'string', 'max:50'],
      'email' => ['nullable', 'email', 'max:150'],
    ], [], ['name' => 'gym name']);

    GymSettings::saveDetails($data);

    session()->flash('success', 'Gym details saved');

    return redirect()->route('settings.edit');
  }

  public function addMethod(): void
  {
    $this->authorize('update', Setting::class);
    $this->methods[] = ['label' => '', 'active' => true];
  }

  /** Only rows that aren't saved yet can be removed; saved methods are deactivated instead. */
  public function removeMethod(int $index): void
  {
    $this->authorize('update', Setting::class);
    if ($index >= count(GymSettings::methods()) && array_key_exists($index, $this->methods)) {
      unset($this->methods[$index]);
      $this->methods = array_values($this->methods);
    }
  }

  public function saveMethods()
  {
    $this->authorize('update', Setting::class);

    $saved = GymSettings::methods();
    $this->methods = array_values(array_map(fn ($row) => [
      'label' => trim((string) ($row['label'] ?? '')),
      'active' => (bool) ($row['active'] ?? false),
    ], $this->methods));

    if (count($this->methods) < count($saved)) {
      // Saved methods can't be removed (stored records use their keys).
      $this->fillFromSettings();
      throw ValidationException::withMessages(['methods' => 'Saved payment methods cannot be removed; deactivate them instead.']);
    }

    $this->validate([
      'methods' => ['required', 'array', 'max:20'],
      'methods.*.label' => ['required', 'string', 'max:' . GymSettings::LABEL_MAX, 'distinct:ignore_case'],
      'methods.*.active' => ['boolean'],
    ], [
      'methods.*.label.required' => 'Enter a name for each method.',
      'methods.*.label.distinct' => 'Each method needs a different name.',
    ]);

    if (! collect($this->methods)->contains('active', true)) {
      throw ValidationException::withMessages(['methods' => 'Keep at least one payment method active.']);
    }

    GymSettings::saveMethods(array_map(fn ($row, $i) => [
      'key' => $saved[$i]['key'] ?? null,
      'label' => $row['label'],
      'active' => $row['active'],
    ], $this->methods, array_keys($this->methods)));

    session()->flash('success', 'Payment methods saved');

    return redirect()->route('settings.edit');
  }

  public function render()
  {
    return view('livewire.admin.settings', [
      'savedCount' => count(GymSettings::methods()),
    ])->extends('layouts.app');
  }

  private function fillFromSettings(): void
  {
    $details = GymSettings::details();
    foreach (GymSettings::DETAIL_FIELDS as $field) {
      $this->{$field} = (string) ($details[$field] ?? '');
    }
    $this->methods = array_map(fn ($m) => ['label' => $m['label'], 'active' => $m['active']], GymSettings::methods());
  }
}
