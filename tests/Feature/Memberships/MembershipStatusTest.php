<?php

namespace Tests\Feature\Memberships;

use App\Enums\ClientMembershipStatus;
use App\Enums\MembershipStatus;
use App\Models\Client;
use App\Models\Membership;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipStatusResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The PHP resolver and the SQL scopes must agree on every case.
 */
class MembershipStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // 15:00 UTC = 10:00 in Jamaica, same calendar day.
        Carbon::setTestNow('2026-12-10 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function membership(string $start, string $end, int $warn = 7, bool $cancelled = false, ?Client $client = null): Membership
    {
        $factory = Membership::factory()->period($start, $end, $warn);
        if ($cancelled) {
            $factory = $factory->cancelled();
        }

        return $factory->create($client ? ['client_id' => $client->id] : []);
    }

    private function assertRecordStatus(Membership $m, MembershipStatus $expected): void
    {
        $this->assertSame($expected, $m->status(), "Resolver status for {$m->start_date->toDateString()}..{$m->end_date->toDateString()}");
        $this->assertTrue(
            Membership::withStatus($expected)->whereKey($m->id)->exists(),
            "Scope {$expected->value} should include membership {$m->id}"
        );
        foreach (MembershipStatus::cases() as $other) {
            if ($other !== $expected) {
                $this->assertFalse(Membership::withStatus($other)->whereKey($m->id)->exists(), "Scope {$other->value} should exclude {$m->id}");
            }
        }
    }

    public function test_business_date_uses_jamaica_time(): void
    {
        Carbon::setTestNow('2026-12-11 03:00:00'); // 22:00 on Dec 10 in Jamaica
        $this->assertSame('2026-12-10', BusinessDate::today()->format('Y-m-d'));
    }

    public function test_record_statuses(): void
    {
        $this->assertRecordStatus($this->membership('2026-12-11', '2027-01-10'), MembershipStatus::Upcoming);
        $this->assertRecordStatus($this->membership('2026-12-10', '2026-12-10'), MembershipStatus::Active);
        $this->assertRecordStatus($this->membership('2026-11-10', '2026-12-10'), MembershipStatus::Active);
        $this->assertRecordStatus($this->membership('2026-11-01', '2026-12-09'), MembershipStatus::Expired);
        $this->assertRecordStatus($this->membership('2026-12-01', '2026-12-31', cancelled: true), MembershipStatus::Cancelled);
        $this->assertRecordStatus($this->membership('2027-01-01', '2027-01-31', cancelled: true), MembershipStatus::Cancelled);
    }

    public function test_expiry_warning_thresholds(): void
    {
        $daily = $this->membership('2026-12-10', '2026-12-10', 0);
        $weeklyIn = $this->membership('2026-12-06', '2026-12-12', 2);
        $weeklyOut = $this->membership('2026-12-07', '2026-12-13', 2);
        $monthlyIn = $this->membership('2026-11-17', '2026-12-16', 7);
        $monthlyOut = $this->membership('2026-11-19', '2026-12-18', 7);

        foreach ([[$daily, true], [$weeklyIn, true], [$weeklyOut, false], [$monthlyIn, true], [$monthlyOut, false]] as [$m, $expected]) {
            $this->assertSame($expected, $m->isExpiringSoon());
            $this->assertSame($expected, Membership::expiringSoonOn()->whereKey($m->id)->exists());
        }
    }

    public function test_client_status_precedence(): void
    {
        $cases = [];

        $c = Client::factory()->create(); // active + old expired => active
        $this->membership('2026-01-01', '2026-01-31', client: $c);
        $this->membership('2026-12-01', '2026-12-31', client: $c);
        $cases[] = [$c, ClientMembershipStatus::Active];

        $c = Client::factory()->create(); // active, in warning window
        $this->membership('2026-11-15', '2026-12-14', client: $c);
        $cases[] = [$c, ClientMembershipStatus::ExpiringSoon];

        $c = Client::factory()->create(); // expiring but already renewed => active
        $this->membership('2026-11-15', '2026-12-14', client: $c);
        $this->membership('2026-12-15', '2027-01-14', client: $c);
        $cases[] = [$c, ClientMembershipStatus::Active];

        $c = Client::factory()->create(); // only future
        $this->membership('2026-12-20', '2027-01-19', client: $c);
        $cases[] = [$c, ClientMembershipStatus::Upcoming];

        $c = Client::factory()->create(); // expired + future => upcoming
        $this->membership('2026-10-01', '2026-10-31', client: $c);
        $this->membership('2026-12-20', '2027-01-19', client: $c);
        $cases[] = [$c, ClientMembershipStatus::Upcoming];

        $c = Client::factory()->create(); // only expired
        $this->membership('2026-10-01', '2026-10-31', client: $c);
        $cases[] = [$c, ClientMembershipStatus::Expired];

        $c = Client::factory()->create(); // cancelled active + expired => expired
        $this->membership('2026-10-01', '2026-10-31', client: $c);
        $this->membership('2026-12-01', '2026-12-31', cancelled: true, client: $c);
        $cases[] = [$c, ClientMembershipStatus::Expired];

        $c = Client::factory()->create(); // only cancelled
        $this->membership('2026-12-01', '2026-12-31', cancelled: true, client: $c);
        $cases[] = [$c, ClientMembershipStatus::None];

        $c = Client::factory()->create(); // nothing
        $cases[] = [$c, ClientMembershipStatus::None];

        foreach ($cases as $i => [$client, $expected]) {
            $resolved = MembershipStatusResolver::forClient($client->memberships()->get());
            $this->assertSame($expected, $resolved, "Case {$i} resolver");

            foreach (ClientMembershipStatus::cases() as $status) {
                $this->assertSame(
                    $status === $expected,
                    Client::withMembershipStatus($status)->whereKey($client->id)->exists(),
                    "Case {$i}: scope {$status->value}"
                );
            }
        }
    }

    public function test_current_membership_selection(): void
    {
        $c = Client::factory()->create();
        $old = $this->membership('2026-01-01', '2026-01-31', client: $c);
        $active = $this->membership('2026-12-01', '2026-12-31', client: $c);
        $next = $this->membership('2027-01-01', '2027-01-31', client: $c);

        $this->assertTrue(MembershipStatusResolver::currentFor($c->memberships()->get())->is($active));

        $active->forceFill(['cancelled_at' => now()])->save();
        $this->assertTrue(MembershipStatusResolver::currentFor($c->memberships()->get())->is($next));

        $next->forceFill(['cancelled_at' => now()])->save();
        $this->assertTrue(MembershipStatusResolver::currentFor($c->memberships()->get())->is($old));
    }

    public function test_remaining_days_includes_today(): void
    {
        $m = $this->membership('2026-12-01', '2026-12-12');
        $this->assertSame(3, $m->remainingDays());
    }
}
