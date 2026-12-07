<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AthleteReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_athlete_report_only_exports_the_selected_athlete_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', UserRole::ClubAdmin)->firstOrFail();
        [$selected, $other] = Athlete::query()->orderBy('id')->limit(2)->get();
        $query = ['from' => '2026-01-01', 'to' => '2026-12-31'];

        $this->actingAs($admin)->get(route('reports.athlete', [$selected, ...$query]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Athlete')
                ->where('athlete.id', $selected->id)
                ->where('athlete.name', $selected->full_name)
                ->where('profile.نام بازیکن', $selected->full_name));

        $csv = $this->actingAs($admin)
            ->get(route('reports.athlete.export', [$selected, ...$query]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString($selected->full_name, $csv);
        $this->assertStringNotContainsString($other->full_name, $csv);
    }
}
