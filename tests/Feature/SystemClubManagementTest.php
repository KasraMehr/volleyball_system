<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\Team;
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

        $this->actingAs($system)->get(route('dashboard'))->assertRedirect(route('system.clubs.index'));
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

    public function test_registration_lists_only_eligible_clubs_and_rejects_cross_club_selection(): void
    {
        $first = Club::create(['name' => 'باشگاه اول', 'status' => 'active']);
        $second = Club::create(['name' => 'باشگاه دوم', 'status' => 'active']);
        $coach = User::create(['club_id' => $first->id, 'name' => 'مربی', 'phone' => '09121111111', 'role' => UserRole::Coach, 'password' => 'password123', 'is_active' => true]);
        $team = Team::create(['club_id' => $first->id, 'name' => 'تیم', 'code' => 'first', 'gender' => 'male', 'age_group' => 'نوجوانان', 'is_active' => true]);
        $coach->assignedTeams()->attach($team->id);

        $this->get(route('athlete.register'))->assertInertia(fn (Assert $page) => $page->component('Auth/RegisterAthlete')->has('clubs', 1)->where('clubs.0.id', $first->id));
        $details = [
            'first_name' => 'علی', 'last_name' => 'رضایی', 'phone' => '09123333333', 'birth_date' => '2010-01-01',
            'gender' => 'male', 'coach_id' => $coach->id, 'team_id' => $team->id,
            'password' => 'strongPassword123', 'password_confirmation' => 'strongPassword123',
        ];
        $this->post(route('athlete.register.store'), $details + ['club_id' => $second->id])->assertSessionHasErrors('team_id');
        $second->update(['status' => 'inactive']);
        $this->post(route('athlete.register.store'), $details + ['club_id' => $second->id])->assertSessionHasErrors('club_id');
        $this->assertSame(0, Athlete::count());
    }
}
