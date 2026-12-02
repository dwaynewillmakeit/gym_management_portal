<?php

namespace Tests\Feature\Authorization;

use App\Http\Livewire\Auth\ChangePassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_user_cannot_log_in(): void
    {
        $user = User::factory()->create();
        $user->is_active = false;
        $user->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_disabled_while_signed_in_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/change-password')->assertOk();

        $user->is_active = false;
        $user->save();

        $this->get('/change-password')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_change_password_requires_the_current_password(): void
    {
        $user = User::factory()->create(); // password: "password"

        Livewire::actingAs($user)->test(ChangePassword::class)
            ->set('current_password', 'wrong-password')
            ->set('password', 'brand-new-password-1')
            ->set('password_confirmation', 'brand-new-password-1')
            ->call('save')
            ->assertHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(ChangePassword::class)
            ->set('current_password', 'password')
            ->set('password', 'brand-new-password-1')
            ->set('password_confirmation', 'brand-new-password-1')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-password-1', $user->fresh()->password));
    }
}
