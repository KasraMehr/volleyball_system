<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AthleteSelfRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_athlete_registers_for_a_coachs_team_and_waits_for_admin_approval(): void
    {
        Storage::fake('local');
        $club = Club::create(['name' => 'باشگاه', 'status' => 'active']);
        $coach = User::create(['club_id' => $club->id, 'name' => 'مربی', 'email' => null, 'phone' => '09121111111', 'role' => UserRole::Coach, 'password' => 'password123', 'is_active' => true]);
        $admin = User::create(['club_id' => $club->id, 'name' => 'مدیر', 'email' => null, 'phone' => '09122222222', 'role' => UserRole::ClubAdmin, 'password' => 'password123', 'is_active' => true]);
        $team = Team::create(['club_id' => $club->id, 'name' => 'تیم پسران', 'code' => 'boys', 'gender' => 'male', 'age_group' => 'نوجوانان', 'is_active' => true]);
        $coach->assignedTeams()->attach($team->id);

        $this->post(route('athlete.register.store'), [
            'first_name' => 'علی', 'last_name' => 'رضایی', 'phone' => '۰۹۱۲۳۳۳۳۳۳۳',
            'birth_date' => '2010-01-01', 'gender' => 'male', 'coach_id' => $coach->id,
            'team_id' => $team->id, 'password' => 'strongPassword123',
            'password_confirmation' => 'strongPassword123',
        ])->assertRedirect(route('athlete.register.documents'));

        $user = User::query()->where('phone', '09123333333')->firstOrFail();
        $this->assertSame(UserRole::Athlete, $user->role);
        $this->assertNull($user->email);
        $this->assertFalse($user->is_active);
        $athlete = $user->athleteProfile;
        $this->assertSame($club->id, $athlete->club_id);
        $this->assertTrue($athlete->teams()->whereKey($team->id)->exists());

        $this->post(route('athlete.register.documents.store'), [
            'portrait' => UploadedFile::fake()->image('portrait.jpg'),
            'sports_insurance' => UploadedFile::fake()->create('insurance.pdf', 20, 'application/pdf'),
            'identity' => UploadedFile::fake()->image('identity.png'),
        ])->assertRedirect(route('athlete.register.payment'));
        $this->post(route('athlete.register.complete'))->assertRedirect(route('login', ['role' => 'athlete']));
        $this->assertSame('submitted', $athlete->fresh()->registration_status);

        $this->post(route('login.store'), ['phone' => '09123333333', 'password' => 'strongPassword123'])->assertSessionHasErrors('phone');
        $this->actingAs($admin)->patch(route('users.toggle', $user))->assertRedirect();
        $this->assertTrue($athlete->fresh()->is_active);
        auth()->logout();
        $this->post(route('login.store'), ['phone' => '+989123333333', 'password' => 'strongPassword123'])->assertRedirect(route('dashboard'));
    }

    public function test_registration_rejects_a_team_not_assigned_to_the_selected_coach(): void
    {
        $club = Club::create(['name' => 'باشگاه', 'status' => 'active']);
        $coach = User::create(['club_id' => $club->id, 'name' => 'مربی', 'phone' => '09121111111', 'role' => UserRole::Coach, 'password' => 'password123', 'is_active' => true]);
        $team = Team::create(['club_id' => $club->id, 'name' => 'تیم پسران', 'code' => 'boys', 'gender' => 'male', 'age_group' => 'نوجوانان', 'is_active' => true]);

        $this->post(route('athlete.register.store'), [
            'first_name' => 'علی', 'last_name' => 'رضایی', 'phone' => '09123333333',
            'birth_date' => '2010-01-01', 'gender' => 'male', 'coach_id' => $coach->id,
            'team_id' => $team->id, 'password' => 'strongPassword123',
            'password_confirmation' => 'strongPassword123',
        ])->assertSessionHasErrors('team_id');

        $this->assertSame(0, Athlete::count());
    }
}
