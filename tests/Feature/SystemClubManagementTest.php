<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Team;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemClubManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_system_admin_can_manage_clubs_and_create_club_admins(): void
    {
        $club = Club::create(['name' => 'باشگاه اول', 'status' => 'active']);
        $manager = User::create(['club_id' => $club->id, 'name' => 'مدیر باشگاه', 'phone' => '09121111111', 'role' => UserRole::ClubAdmin, 'password' => 'password123', 'is_active' => true]);
        $system = User::create(['name' => 'مدیر کل', 'phone' => '09122222222', 'role' => UserRole::SystemAdmin, 'password' => 'password123', 'is_active' => true]);

        $this->actingAs($manager)->get(route('system.clubs.index'))->assertForbidden();
        $this->post(route('system.clubs.store'), ['name' => 'باشگاه دوم'])->assertForbidden();
        $this->post(route('users.store'), ['name' => 'نفوذ', 'phone' => '09123333333', 'role' => 'system_admin', 'password' => 'password123'])->assertSessionHasErrors('role');

        $this->actingAs($system)->get(route('dashboard'))->assertRedirect(route('system.dashboard'));
        $this->get(route('system.dashboard'))->assertInertia(fn (Assert $page) => $page->component('System/Dashboard')->where('stats.clubs', 1));
        $this->get(route('system.clubs.index'))->assertOk();
        $this->post(route('system.clubs.store'), ['name' => 'باشگاه دوم', 'city' => 'تهران'])->assertRedirect();
        $second = Club::where('name', 'باشگاه دوم')->firstOrFail();
        $this->post(route('system.clubs.admins.store', $second), [
            'name' => 'مدیر دوم', 'phone' => '09124444444', 'password' => 'SecurePassword123', 'password_confirmation' => 'SecurePassword123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['club_id' => $second->id, 'role' => 'club_admin', 'phone' => '09124444444']);
        $this->patch(route('system.clubs.status', $second), ['status' => 'inactive'])->assertRedirect();
        $this->assertSame('inactive', $second->fresh()->status);
    }

    public function test_registration_lists_all_active_clubs_and_rejects_cross_club_selection(): void
    {
        $first = Club::create(['name' => 'باشگاه اول', 'status' => 'active']);
        $second = Club::create(['name' => 'باشگاه دوم', 'status' => 'active']);
        $coach = User::create(['club_id' => $first->id, 'name' => 'مربی', 'phone' => '09121111111', 'role' => UserRole::Coach, 'password' => 'password123', 'is_active' => true]);
        $team = Team::create(['club_id' => $first->id, 'name' => 'تیم', 'code' => 'first', 'gender' => 'male', 'age_group' => 'نوجوانان', 'is_active' => true]);
        $coach->assignedTeams()->attach($team->id);

        $this->get(route('athlete.register'))->assertInertia(fn (Assert $page) => $page->component('Auth/RegisterAthlete')
            ->has('clubs', 2)->where('clubs.0.id', $first->id)->where('clubs.0.registration_ready', true)
            ->where('clubs.1.id', $second->id)->where('clubs.1.registration_ready', false)
            ->has('coaches', 1)->where('coaches.0.club_id', $first->id));
        $details = [
            'first_name' => 'علی', 'last_name' => 'رضایی', 'phone' => '09123333333', 'birth_date' => '2010-01-01',
            'gender' => 'male', 'coach_id' => $coach->id, 'team_id' => $team->id,
            'password' => 'strongPassword123', 'password_confirmation' => 'strongPassword123',
        ];
        $this->post(route('athlete.register.store'), $details + ['club_id' => $second->id])->assertSessionHasErrors('team_id');
        $second->update(['status' => 'inactive']);
        $this->get(route('athlete.register'))->assertInertia(fn (Assert $page) => $page->has('clubs', 1));
        $this->post(route('athlete.register.store'), $details + ['club_id' => $second->id])->assertSessionHasErrors('club_id');
        $this->assertSame(0, Athlete::count());
    }

    public function test_system_reports_are_aggregate_date_filtered_and_restricted_to_system_admin(): void
    {
        $first = Club::create(['name' => 'باشگاه اول', 'status' => 'active']);
        $second = Club::create(['name' => 'باشگاه دوم', 'status' => 'active']);
        $manager = User::create(['club_id' => $first->id, 'name' => 'مدیر باشگاه', 'phone' => '09121111111', 'role' => UserRole::ClubAdmin, 'password' => 'password123', 'is_active' => true]);
        $system = User::create(['name' => 'مدیر کل', 'phone' => '09122222222', 'role' => UserRole::SystemAdmin, 'password' => 'password123', 'is_active' => true]);
        $athlete = Athlete::create(['club_id' => $first->id, 'membership_number' => 'VB-REPORT-1', 'first_name' => 'علی', 'last_name' => 'رضایی', 'gender' => 'male', 'is_active' => true]);
        $team = Team::create(['club_id' => $first->id, 'name' => 'تیم', 'code' => 'report-first', 'gender' => 'male', 'age_group' => 'نوجوانان', 'is_active' => true]);
        TrainingSession::create(['club_id' => $first->id, 'team_id' => $team->id, 'session_date' => '2026-12-10', 'starts_at' => '10:00']);
        $invoice = Invoice::create(['club_id' => $first->id, 'athlete_id' => $athlete->id, 'title' => 'شهریه', 'amount' => 100000, 'discount' => 0, 'due_date' => '2026-12-15', 'payment_token' => str_repeat('a', 64)]);
        Payment::create(['club_id' => $first->id, 'invoice_id' => $invoice->id, 'athlete_id' => $athlete->id, 'amount' => 100000, 'method' => 'cash', 'status' => 'successful', 'paid_at' => '2026-12-11 12:00:00']);
        $range = ['from' => '2026-12-01', 'to' => '2026-12-31'];

        $this->actingAs($manager)->get(route('system.reports.index', $range))->assertForbidden();
        $this->get(route('system.reports.export', $range))->assertForbidden();
        $this->actingAs($system)->get(route('system.reports.index', $range))->assertInertia(fn (Assert $page) => $page
            ->component('System/Reports')->where('summary.clubs', 2)->where('summary.registrations', 1)
            ->where('summary.sessions', 1)->where('summary.collected', 100000)
            ->where('clubs.0.collected', 100000)->where('clubs.1.collected', 0));
        $this->get(route('system.reports.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertInertia(fn (Assert $page) => $page->where('summary.sessions', 0)->where('summary.collected', 0));
        $this->get(route('system.reports.export', $range))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
