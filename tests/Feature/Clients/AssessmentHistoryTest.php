<?php

namespace Tests\Feature\Clients;

use App\Livewire\Client\Assessments;
use App\Models\BodyAssessment;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssessmentHistoryTest extends TestCase
{
    use RefreshDatabase;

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

    private function staff()
    {
        return $this->userWithPermissions('view clients', 'view progress reports', 'add progress reports', 'edit progress reports', 'delete progress reports');
    }

    public function test_first_assessment_is_initial_and_later_ones_are_not(): void
    {
        $user = $this->staff();
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Assessments::class, ['client' => $client])
            ->call('openAddEditModal')
            ->assertSet('form.assessed_on', '2026-12-10')
            ->set('form.values.weight', '200')
            ->set('form.values.waist', '38.5')
            ->set('form.notes', 'Baseline')
            ->call('save')->assertHasNoErrors();

        Livewire::actingAs($user)->test(Assessments::class, ['client' => $client])
            ->call('openAddEditModal')
            ->set('form.assessed_on', '2026-12-09')
            ->set('form.values.weight', '195')
            ->call('save')->assertHasNoErrors();

        $all = $client->bodyAssessments()->orderBy('id')->get();
        $this->assertSame([true, false], $all->pluck('is_initial')->all());
        $this->assertSame(['200.00', '38.50', 'Baseline'], [$all[0]->weight, $all[0]->waist, $all[0]->notes]);
        $this->assertSame($user->id, (int) $all[0]->created_by);
    }

    public function test_validation_rules(): void
    {
        $user = $this->staff();
        $client = Client::factory()->create();
        $c = fn () => Livewire::actingAs($user)->test(Assessments::class, ['client' => $client])->call('openAddEditModal');

        $c()->call('save')->assertHasErrors(['form.values']); // nothing measured
        $c()->set('form.values.weight', '1800')->call('save')->assertHasErrors(['form.values.weight']);
        $c()->set('form.values.body_fat', '-5')->call('save')->assertHasErrors(['form.values.body_fat']);
        $c()->set('form.values.arm', '12.345')->call('save')->assertHasErrors(['form.values.arm']);
        $c()->set('form.values.waist', '32 in')->call('save')->assertHasErrors(['form.values.waist']);
        $c()->set('form.values.weight', '180')->set('form.assessed_on', '2026-12-11')->call('save')->assertHasErrors(['form.assessed_on']);
        $c()->set('form.values.weight', '180')->set('form.assessed_on', 'not-a-date')->call('save')->assertHasErrors(['form.assessed_on']);

        $this->assertSame(0, BodyAssessment::count());
    }

    public function test_profile_shows_initial_vs_latest_and_history(): void
    {
        $user = $this->staff();
        $client = Client::factory()->create();
        BodyAssessment::factory()->initial()->create(['client_id' => $client->id, 'assessed_on' => '2026-01-05', 'weight' => '210.00', 'waist' => '40.00', 'arm' => null]);
        BodyAssessment::factory()->create(['client_id' => $client->id, 'assessed_on' => '2026-11-20', 'weight' => '196.50', 'waist' => '37.25', 'arm' => null]);

        $this->actingAs($user)->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()
            ->assertSee('Weight (lb)')
            ->assertSee('210 lb')
            ->assertSee('196.5 lb')
            ->assertSee('-13.5')
            ->assertSee('37.25 in')
            ->assertSee('Jan 05, 2026');
    }

    public function test_unconvertible_legacy_values_are_visible(): void
    {
        $user = $this->staff();
        $a = BodyAssessment::factory()->create(['legacy_source' => 'progress_report', 'legacy_id' => 77, 'legacy_unparsed' => ['weight' => '85kg']]);

        $this->actingAs($user)->get(route('clients.show', ['client' => $a->client_id]))
            ->assertOk()->assertSee('could not be converted', false)->assertSee('85kg');
    }
}
