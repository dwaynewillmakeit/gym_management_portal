<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Settings;
use App\Livewire\Finance\Expenses;
use App\Models\AuditLog;
use App\Models\FinanceTransaction;
use App\Models\Setting;
use App\Support\Documents\ReceiptPdf;
use App\Support\Settings\GymSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/** MVP 16 gym settings (C82, R57). */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_needs_manage_settings(): void
    {
        $this->actingAs($this->userWithPermissions('view audit log'))->get('/settings')->assertForbidden();
        Livewire::actingAs($this->userWithPermissions('view clients'))->test(Settings::class)->assertForbidden();

        $this->actingAs($this->userWithPermissions('manage settings'))->get('/settings')->assertOk()
            ->assertSee('Gym details')->assertSee('Payment methods')->assertSee('Bank transfer');
    }

    public function test_gym_details_are_saved_applied_and_audited(): void
    {
        $admin = $this->userWithPermissions('manage settings');

        Livewire::actingAs($admin)->test(Settings::class)
            ->set('name', '')
            ->call('saveDetails')
            ->assertHasErrors('name')
            ->set('name', 'Cutz Test Gym')
            ->set('address', '1 Main Street, Kingston')
            ->set('email', 'not-an-email')
            ->call('saveDetails')
            ->assertHasErrors('email')
            ->set('email', 'info@gym.test')
            ->call('saveDetails')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.edit'));

        $this->assertSame('Cutz Test Gym', config('gym.name'));
        $this->assertSame('info@gym.test', config('gym.email'));
        $this->assertNull(config('gym.phone'));

        // A fresh request (cache filled from the database) applies the same values.
        config(['gym.name' => 'Something else']);
        Cache::forget(GymSettings::CACHE_KEY);
        GymSettings::apply();
        $this->assertSame('Cutz Test Gym', config('gym.name'));

        $entry = AuditLog::where('event', 'settings_changed')->sole();
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame('Gym details', $entry->auditable_label);
        $this->assertSame('Cutz Test Gym', $entry->new_values['name']);
        $this->assertSame('1 Main Street, Kingston', $entry->new_values['address']);
        $this->assertArrayNotHasKey('phone', $entry->new_values); // unchanged fields are left out
        $this->assertSame($admin->id, (int) Setting::where('key', Setting::GYM_DETAILS)->value('updated_by'));
    }

    public function test_payment_methods_can_be_added_renamed_and_deactivated_but_not_removed(): void
    {
        $admin = $this->userWithPermissions('manage settings');

        Livewire::actingAs($admin)->test(Settings::class)
            ->call('addMethod')
            ->set('methods.4.label', 'Mobile Money')
            ->set('methods.1.label', 'Card (POS)')
            ->set('methods.3.active', false)
            ->call('saveMethods')
            ->assertHasNoErrors();

        $this->assertSame(['cash' => 'Cash', 'card' => 'Card (POS)', 'bank_transfer' => 'Bank transfer', 'mobile_money' => 'Mobile Money'], config('gym.payment_methods'));
        $this->assertSame('Other', config('gym.payment_method_labels')['other']);
        $entry = AuditLog::where('event', 'settings_changed')->sole();
        $this->assertSame(['card' => 'Card', 'other' => 'Other', 'mobile_money' => null], $entry->old_values);
        $this->assertSame(['card' => 'Card (POS)', 'other' => 'Other (inactive)', 'mobile_money' => 'Mobile Money'], $entry->new_values);

        // Saved rows can't be dropped, labels must differ, one must stay active.
        Livewire::actingAs($admin)->test(Settings::class)
            ->set('methods', [['label' => 'Cash', 'active' => true]])
            ->call('saveMethods')
            ->assertHasErrors('methods');
        Livewire::actingAs($admin)->test(Settings::class)
            ->set('methods.1.label', 'cash')
            ->call('saveMethods')
            ->assertHasErrors('methods.1.label');
        Livewire::actingAs($admin)->test(Settings::class)
            ->set('methods.0.active', false)->set('methods.1.active', false)->set('methods.2.active', false)->set('methods.4.active', false)
            ->call('saveMethods')
            ->assertHasErrors('methods');

        // Only new rows can be removed.
        Livewire::actingAs($admin)->test(Settings::class)
            ->call('removeMethod', 0)
            ->assertCount('methods', 5);
    }

    public function test_inactive_methods_are_not_offered_but_old_records_keep_their_label(): void
    {
        GymSettings::saveMethods([
            ['key' => 'cash', 'label' => 'Cash', 'active' => true],
            ['key' => 'card', 'label' => 'Card', 'active' => true],
            ['key' => 'bank_transfer', 'label' => 'Bank transfer', 'active' => true],
            ['key' => 'other', 'label' => 'Other', 'active' => false],
        ]);
        $old = FinanceTransaction::factory()->create(['method' => 'other', 'description' => 'Old entry']);
        $this->assertSame('Other', $old->methodLabel());

        $user = $this->userWithPermissions('view expenses', 'add expenses', 'edit expenses');

        // New entries can't use the inactive method.
        Livewire::actingAs($user)->test(Expenses::class)
            ->call('openAddEditModal')
            ->set('form.finance_category_id', (string) $old->finance_category_id)
            ->set('form.amount', '500')
            ->set('form.description', 'New entry')
            ->set('form.method', 'other')
            ->call('save')
            ->assertHasErrors('form.method');

        // An old entry may keep it when edited.
        Livewire::actingAs($user)->test(Expenses::class)
            ->call('openAddEditModal', $old->id)
            ->assertSee('Other (inactive)')
            ->set('form.amount', '750')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('750.00', (string) $old->fresh()->amount);
    }

    public function test_receipts_use_the_saved_gym_details(): void
    {
        GymSettings::saveDetails(['name' => 'Receipt Test Gym', 'phone' => '876-555-0100']);

        $this->assertSame('Receipt Test Gym', config('gym.name'));
        $html = view('documents.layout', ['title' => 'Test'])->render();
        $this->assertStringContainsString('Receipt Test Gym', $html);
        $this->assertStringContainsString('876-555-0100', $html);
    }
}
