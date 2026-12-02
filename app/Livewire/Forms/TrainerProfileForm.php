<?php

namespace App\Livewire\Forms;

use App\Models\TrainerProfile;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Trainer profile fields (decisions R26). The staff account is only chosen
 * when onboarding; the active flag is changed with Deactivate / Reactivate,
 * because deactivating also ends assignments.
 */
class TrainerProfileForm extends Form
{
  public const BIO_MAX = 2000;

  /** Not a public property, so the browser can never change it. */
  protected ?int $profileId = null;

  public string $user_id = '';
  public string $phone = '';
  public string $specialties = '';
  public string $bio = '';
  public string $started_on = '';

  public function setProfile(TrainerProfile $profile): void
  {
    $this->reset();
    $this->user_id = (string) $profile->user_id;
    $this->phone = (string) $profile->phone;
    $this->specialties = (string) $profile->specialties;
    $this->bio = (string) $profile->bio;
    $this->started_on = $profile->started_on?->format('Y-m-d') ?? '';
  }

  protected function rules(): array
  {
    $rules = [
      'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]{7,30}$/'],
      'specialties' => ['nullable', 'string', 'max:255'],
      'bio' => ['nullable', 'string', 'max:' . self::BIO_MAX],
      'started_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
    ];

    if ($this->profileId === null) {
      $rules['user_id'] = [
        'required', 'integer',
        Rule::exists('users', 'id')->where('is_active', true),
        Rule::unique('trainer_profiles', 'user_id'),
      ];
    }

    return $rules;
  }

  protected function messages(): array
  {
    return [
      'user_id.required' => 'Choose the staff account for this trainer.',
      'user_id.exists' => 'Choose an active staff account.',
      'user_id.unique' => 'This staff member is already a trainer.',
      'phone.regex' => 'Enter a valid phone number.',
    ];
  }

  /** Validated values ready for the model. user_id is only included when onboarding. */
  public function values(?int $profileId = null): array
  {
    $this->profileId = $profileId;
    $data = $this->validate();

    $values = [
      'phone' => $this->blankToNull($data['phone']),
      'specialties' => $this->blankToNull($data['specialties']),
      'bio' => $this->blankToNull($data['bio']),
      'started_on' => $this->blankToNull($data['started_on']),
    ];

    if ($profileId === null) {
      $values['user_id'] = (int) $data['user_id'];
    }

    return $values;
  }

  private function blankToNull(?string $value): ?string
  {
    $value = trim((string) $value);

    return $value === '' ? null : $value;
  }
}
