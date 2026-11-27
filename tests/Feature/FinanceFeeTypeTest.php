<?php

namespace Tests\Feature;

use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceFeeTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_issue_term_fee_for_all_active_team_athletes(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@volleyball.ir')->firstOrFail();
        $team = Team::query()->where('club_id', $admin->club_id)->with('athletes')->firstOrFail();
        $activeAthleteIds = $team->athletes->where('is_active', true)->pluck('id');

        $response = $this->actingAs($admin)->post('/finance/issues', [
            'team_id' => $team->id,
            'frequency' => 'term',
            'title' => 'شهریه ترم پاییز آزمون',
            'amount' => 5_400_000,
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        $response->assertSessionHasNoErrors();

        $plan = FeePlan::query()->where('title', 'شهریه ترم پاییز آزمون')->firstOrFail();
        $this->assertSame('term', $plan->frequency);
        $this->assertSame($activeAthleteIds->count(), Invoice::query()->where('fee_plan_id', $plan->id)->count());
        $this->assertEqualsCanonicalizing(
            $activeAthleteIds->all(),
            Invoice::query()->where('fee_plan_id', $plan->id)->pluck('athlete_id')->all(),
        );
    }
}
