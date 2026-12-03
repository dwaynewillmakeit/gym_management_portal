<?php

namespace Tests\Feature\Communication;

use App\Livewire\Communication\ClientMessages;
use App\Livewire\Communication\Compose;
use App\Mail\ClientMessageMail;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\ClientMessage;
use App\Models\ClientTrainerAssignment;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Models\TrainerProfile;
use App\Support\Communication\WhatsApp;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ClientCommunicationTest extends TestCase
{
    use RefreshDatabase;

    private const SENDER = ['view clients', 'view memberships', 'view payment records', 'view client messages', 'send client messages'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function paidMembership(array $client = [], string $start = '2026-12-01', string $end = '2026-12-31'): Membership
    {
        $c = Client::factory()->create($client + ['name' => 'Kayla Brown', 'email' => 'kayla@example.test', 'telephone' => '876-555-0100']);
        $m = Membership::factory()->period($start, $end)->create(['client_id' => $c->id, 'plan_name' => 'Monthly']);
        PaymentRecord::factory()->create([
            'client_id' => $c->id, 'membership_id' => $m->id, 'amount' => '5000.00', 'date_paid' => $start,
            'period_start' => $start, 'period_end' => $end, 'method' => 'cash', 'reference' => 'TX-9',
        ]);

        return $m;
    }

    // ----- PDFs -----

    public function test_receipt_pdf_downloads_for_staff_who_can_see_payments(): void
    {
        $m = $this->paidMembership();
        $user = $this->userWithPermissions('view memberships', 'view payment records');

        $response = $this->actingAs($user)->get(route('memberships.receipt', ['membership' => $m->id]));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('receipt-R-' . str_pad((string) $m->payment->id, 6, '0', STR_PAD_LEFT) . '.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $this->actingAs($this->userWithPermissions('view memberships'))
            ->get(route('memberships.receipt', ['membership' => $m->id]))->assertForbidden();

        $unpaid = Membership::factory()->create();
        $this->actingAs($user)->get(route('memberships.receipt', ['membership' => $unpaid->id]))->assertForbidden();
        $this->actingAs($this->adminUser())->get(route('memberships.receipt', ['membership' => $unpaid->id]))->assertNotFound();

        $m->payment->delete();
        $this->actingAs($user)->get(route('memberships.receipt', ['membership' => $m->id]))->assertForbidden();
    }

    public function test_progress_pdf_downloads_with_progress_access(): void
    {
        $client = Client::factory()->create(['name' => 'Ann Lee']);
        BodyAssessment::factory()->create(['client_id' => $client->id, 'assessed_on' => '2026-11-01', 'weight' => '180.00']);
        BodyAssessment::factory()->create(['client_id' => $client->id, 'assessed_on' => '2026-12-01', 'weight' => '175.50']);
        $user = $this->userWithPermissions('view clients', 'view progress reports');

        $response = $this->actingAs($user)->get(route('clients.progress.pdf', ['client' => $client->id, 'range' => '90']));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('progress-ann-lee-90.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $this->actingAs($this->userWithPermissions('view clients'))
            ->get(route('clients.progress.pdf', ['client' => $client->id]))->assertForbidden();

        $this->actingAs($user)->get(route('clients.progress', ['client' => $client->id]))->assertSee('progress/pdf');
    }

    // ----- Email -----

    public function test_receipt_email_attaches_the_pdf_and_is_logged(): void
    {
        Mail::fake();
        $m = $this->paidMembership();
        $user = $this->userWithPermissions(...self::SENDER);

        Livewire::actingAs($user)->test(Compose::class, ['client' => $m->client, 'type' => 'receipt', 'membership' => $m])
            ->assertSet('subject', 'Your Cutz & Curvz Fitness receipt')
            ->assertSee('will be attached')
            ->set('body', 'Thanks Kayla!')
            ->call('sendEmail')
            ->assertHasNoErrors()
            ->assertRedirect(route('memberships.show', ['membership' => $m->id]));

        Mail::assertSent(ClientMessageMail::class, function (ClientMessageMail $mail) use ($m) {
            return $mail->hasTo('kayla@example.test')
                && $mail->mailSubject === 'Your Cutz & Curvz Fitness receipt'
                && $mail->text === 'Thanks Kayla!'
                && str_starts_with($mail->pdf['name'], 'receipt-R-')
                && str_starts_with($mail->pdf['content'], '%PDF');
        });

        $log = ClientMessage::sole();
        $this->assertSame(['receipt', 'email', 'kayla@example.test', 'sent', $m->id, $user->id], [$log->type, $log->channel, $log->recipient, $log->status, (int) $log->membership_id, (int) $log->created_by]);
        $this->assertNull($log->error);
        $this->assertStringStartsWith('receipt-R-', $log->attachment);
    }

    public function test_free_text_message_validation_and_missing_email(): void
    {
        Mail::fake();
        $user = $this->userWithPermissions(...self::SENDER);
        $client = Client::factory()->create(['email' => null]);

        Livewire::actingAs($user)->test(Compose::class, ['client' => $client])
            ->set('subject', 'Hello')->set('body', 'See you Monday')
            ->call('sendEmail')->assertHasErrors(['subject']);

        $client->forceFill(['email' => 'pat@example.test'])->save();
        Livewire::actingAs($user)->test(Compose::class, ['client' => $client])
            ->set('subject', '')->set('body', '')
            ->call('sendEmail')->assertHasErrors(['subject', 'body'])
            ->set('subject', str_repeat('x', 151))->set('body', 'ok')
            ->call('sendEmail')->assertHasErrors(['subject']);

        Mail::assertNothingSent();
        $this->assertSame(0, ClientMessage::count());

        Livewire::actingAs($user)->test(Compose::class, ['client' => $client])
            ->set('subject', 'Holiday hours')->set('body', "Hi Pat,\nWe open at 8 tomorrow.")
            ->call('sendEmail')->assertHasNoErrors()->assertRedirect(route('clients.show', ['client' => $client->id]));
        Mail::assertSent(ClientMessageMail::class, fn ($mail) => $mail->pdf === null && $mail->hasTo('pat@example.test'));
    }

    public function test_failed_send_is_logged_and_reported(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Connection could not be established with host smtp.test'));
        $user = $this->userWithPermissions(...self::SENDER);
        $client = Client::factory()->create(['email' => 'pat@example.test']);

        Livewire::actingAs($user)->test(Compose::class, ['client' => $client])
            ->set('subject', 'Hi')->set('body', 'Test')
            ->call('sendEmail')->assertRedirect(route('clients.show', ['client' => $client->id]));

        $log = ClientMessage::sole();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('Connection could not be established', $log->error);
        $this->assertStringContainsString('could not be sent', session('error'));
    }

    public function test_progress_report_email_uses_the_chosen_period(): void
    {
        Mail::fake();
        $client = Client::factory()->create(['name' => 'Ann Lee', 'email' => 'ann@example.test']);
        $user = $this->userWithPermissions('view clients', 'view progress reports', 'view client messages', 'send client messages');

        Livewire::actingAs($user)->test(Compose::class, ['client' => $client, 'type' => 'progress', 'range' => '30'])
            ->assertSee('progress-ann-lee-30.pdf')
            ->call('sendEmail')->assertHasNoErrors()
            ->assertRedirect(route('clients.progress', ['client' => $client->id, 'range' => '30']));

        Mail::assertSent(ClientMessageMail::class, fn ($mail) => $mail->pdf['name'] === 'progress-ann-lee-30.pdf');
    }

    // ----- WhatsApp -----

    public function test_whatsapp_numbers_are_normalised(): void
    {
        $this->assertSame('18765550100', WhatsApp::number('876-555-0100'));
        $this->assertSame('18765550100', WhatsApp::number('(876) 555 0100'));
        $this->assertSame('18765550100', WhatsApp::number('555-0100'));
        $this->assertSame('18765550100', WhatsApp::number('+1 876 555 0100'));
        $this->assertNull(WhatsApp::number('12345'));
        $this->assertNull(WhatsApp::number(null));
        $this->assertSame('https://wa.me/18765550100?text=Hi%20there%0A%26%20bye', WhatsApp::link('18765550100', "Hi there\n& bye"));

        // Greetings skip titles.
        $this->assertSame('Tyson', \App\Support\Communication\Templates::firstName('Dr. Tyson Dicki'));
        $this->assertSame('Ann', \App\Support\Communication\Templates::firstName('Mrs Ann Lee'));
        $this->assertSame('Kayla', \App\Support\Communication\Templates::firstName('Kayla'));
    }

    public function test_reminder_opens_whatsapp_and_is_logged_as_opened(): void
    {
        $m = $this->paidMembership([], '2026-11-15', '2026-12-14');
        $user = $this->userWithPermissions(...self::SENDER);

        $component = Livewire::actingAs($user)->test(Compose::class, ['client' => $m->client, 'type' => 'reminder', 'membership' => $m])
            ->assertSee('WhatsApp')
            ->call('openWhatsapp')->assertHasNoErrors();
        $this->assertStringStartsWith('https://wa.me/18765550100?text=Hi%20Kayla', $component->get('whatsappUrl'));
        $this->assertStringContainsString('Dec%2014%2C%202026', $component->get('whatsappUrl'));

        $log = ClientMessage::sole();
        $this->assertSame(['reminder', 'whatsapp', '+18765550100', 'opened'], [$log->type, $log->channel, $log->recipient, $log->status]);

        $this->actingAs($user)->get(route('memberships.show', ['membership' => $m->id]))
            ->assertOk()->assertSee('Reminder opened in WhatsApp Dec 10, 2026')->assertSee('Send reminder');
    }

    public function test_whatsapp_is_not_offered_for_attachments_or_unusable_numbers(): void
    {
        $m = $this->paidMembership(['telephone' => '12345']);
        $user = $this->userWithPermissions(...self::SENDER);

        Livewire::actingAs($user)->test(Compose::class, ['client' => $m->client])
            ->assertDontSee('bxl-whatsapp')
            ->call('openWhatsapp')->assertHasErrors(['body']);

        $m->client->forceFill(['telephone' => '876-555-0100'])->save();
        Livewire::actingAs($user)->test(Compose::class, ['client' => $m->client->fresh(), 'type' => 'receipt', 'membership' => $m])
            ->assertDontSee('bxl-whatsapp')
            ->call('openWhatsapp')->assertHasErrors(['body']);
        $this->assertSame(0, ClientMessage::count());
    }

    // ----- Access -----

    public function test_sending_needs_permissions_visibility_and_an_active_membership_for_reminders(): void
    {
        $m = $this->paidMembership();

        $viewOnly = $this->userWithPermissions('view clients', 'view memberships', 'view client messages');
        Livewire::actingAs($viewOnly)->test(Compose::class, ['client' => $m->client])->assertForbidden();

        $noPayments = $this->userWithPermissions('view clients', 'view memberships', 'view client messages', 'send client messages');
        Livewire::actingAs($noPayments)->test(Compose::class, ['client' => $m->client, 'type' => 'receipt', 'membership' => $m])->assertForbidden();
        $this->actingAs($noPayments)->get(route('memberships.show', ['membership' => $m->id]))
            ->assertOk()->assertDontSee('Receipt PDF')->assertDontSee('Email receipt')->assertSee('Send reminder');

        $sender = $this->userWithPermissions(...self::SENDER);
        $expired = Membership::factory()->period('2026-10-01', '2026-10-31')->create(['client_id' => $m->client_id]);
        Livewire::actingAs($sender)->test(Compose::class, ['client' => $m->client, 'type' => 'reminder', 'membership' => $expired])->assertForbidden();
        Livewire::actingAs($this->adminUser())->test(Compose::class, ['client' => $m->client, 'type' => 'reminder', 'membership' => $expired])->assertForbidden();

        $other = Client::factory()->create();
        Livewire::actingAs($sender)->test(Compose::class, ['client' => $other, 'type' => 'receipt', 'membership' => $m])->assertNotFound();

        // Trainers only reach their assigned clients.
        $trainer = $this->userWithPermissions('view assigned clients', 'view client messages', 'send client messages');
        Livewire::actingAs($trainer)->test(Compose::class, ['client' => $m->client])->assertForbidden();
        ClientTrainerAssignment::factory()->create(['client_id' => $m->client_id, 'trainer_profile_id' => TrainerProfile::factory()->create(['user_id' => $trainer->id])->id]);
        Livewire::actingAs($trainer)->test(Compose::class, ['client' => $m->client])->assertOk();
    }

    public function test_message_history_on_the_client_profile(): void
    {
        Mail::fake();
        $m = $this->paidMembership();
        $sender = $this->userWithPermissions(...self::SENDER);
        Livewire::actingAs($sender)->test(Compose::class, ['client' => $m->client])
            ->set('subject', 'Class moved')->set('body', 'Spin is at 6 today.')->call('sendEmail');

        $this->actingAs($sender)->get(route('clients.show', ['client' => $m->client_id]))
            ->assertOk()->assertSee('Messages')->assertSee('Class moved')->assertSee('Sent');

        $viewer = $this->userWithPermissions('view clients', 'view client messages');
        Livewire::actingAs($viewer)->test(ClientMessages::class, ['client' => $m->client])
            ->assertSee('Class moved')->assertDontSee('bx-message-square-dots');

        $noHistory = $this->userWithPermissions('view clients');
        Livewire::actingAs($noHistory)->test(ClientMessages::class, ['client' => $m->client])->assertDontSee('Class moved');
    }
}
