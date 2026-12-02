<?php

namespace App\Livewire\Forms;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Form;

class UserForm extends Form
{
  public string $name = '';
  public string $email = '';
  public string $password = '';
  public bool $isChangingPassword = false;
  public string $isAccountActive = 'active';

  public function setUser(User $user): void
  {
    $this->reset();

    $this->name = (string) $user->name;
    $this->email = (string) $user->email;
    $this->isAccountActive = $user->is_active ? 'active' : 'disable';
  }

  /** A password is needed for new users, or when an edit ticks "Change Password". */
  public function needsPassword(): bool
  {
    return ! $this->getComponent()->userId || $this->isChangingPassword;
  }

  protected function rules(): array
  {
    return [
      'name' => 'required|min:3',
      'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->getComponent()->userId)],
      'password' => $this->needsPassword() ? ['required', Password::defaults()] : ['nullable'],
      'isChangingPassword' => 'boolean',
      'isAccountActive' => 'required|in:active,disable',
    ];
  }
}
