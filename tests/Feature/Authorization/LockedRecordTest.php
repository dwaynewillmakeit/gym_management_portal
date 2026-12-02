<?php

namespace Tests\Feature\Authorization;

use App\Livewire\Client\Create;
use App\Livewire\Client\Payment;
use App\Livewire\ProgressReport\Show;
use App\Livewire\Role\All as RoleAll;
use App\Livewire\User\All as UserAll;
use App\Models\Client;
use App\Models\PaymentRecord;
use App\Models\ProgressReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Which record a form saves to is held in #[Locked] properties, so the
 * browser cannot point a form at a different record.
 */
class LockedRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_form_cannot_be_pointed_at_another_client(): void
    {
        $user = $this->userWithPermissions('add clients', 'edit clients');
        $other = Client::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($user)->test(Create::class, ['client' => new Client()])
            ->set('clientId', $other->id);
    }

    public function test_payment_form_cannot_be_pointed_at_another_payment(): void
    {
        $user = $this->userWithPermissions('view payment records', 'edit payment records');
        $payment = PaymentRecord::factory()->create();
        $other = PaymentRecord::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($user)->test(Payment::class, ['client' => $payment->client])
            ->call('openAddEditPaymentModal', $payment->id)
            ->set('paymentRecordId', $other->id);
    }

    public function test_progress_report_form_cannot_be_pointed_at_another_report(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'delete progress reports');
        $report = ProgressReport::factory()->create();
        $other = ProgressReport::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($user)->test(Show::class, ['client' => $report->client])
            ->set('selectedProgressReportId', $other->id);
    }

    public function test_user_form_cannot_be_pointed_at_an_admin(): void
    {
        $manager = $this->userWithPermissions('view user accounts', 'edit user accounts');
        $staff = User::factory()->create();
        $admin = $this->adminUser();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($manager)->test(UserAll::class)
            ->call('openAddEditUserModal', $staff->id)
            ->set('userId', $admin->id);
    }

    public function test_role_form_cannot_be_pointed_at_the_admin_role(): void
    {
        $manager = $this->userWithPermissions('manage roles');

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($manager)->test(RoleAll::class)
            ->set('roleId', 1);
    }

    public function test_diet_plan_description_is_required_when_on_a_diet_plan(): void
    {
        $user = $this->userWithPermissions('add clients');

        Livewire::actingAs($user)->test(Create::class, ['client' => new Client()])
            ->set('form.is_on_diet_plan', '1')
            ->call('save')
            ->assertHasErrors('form.diet_plan_description');

        $this->assertSame(0, Client::count());
    }
}
