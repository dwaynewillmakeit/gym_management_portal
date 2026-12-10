<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Component;

class ChangePassword extends Component
{
  public string $current_password = '';
  public string $password = '';
  public string $password_confirmation = '';

  public function render()
  {
    return view('livewire.auth.change-password')->extends("layouts.app");
  }

  public function save()
  {
    $this->validate([
      'current_password' => ['required', 'current_password:web'],
      'password' => ['required', Rules\Password::defaults(), 'confirmed', 'different:current_password'],
      'password_confirmation' => ['required'],
    ], [
      'current_password.current_password' => 'Your current password is incorrect.',
      'password.different' => 'The new password must be different from your current password.',
    ]);

    $user = auth()->user();
    $user->password = Hash::make($this->password);
    $user->save();

    $this->reset(['current_password', 'password', 'password_confirmation']);

    session()->flash('success', 'Your password has been updated.');

    return redirect()->route('change-password');
  }
}
