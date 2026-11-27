<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\ChatThread;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guardian_conversations_are_visible_only_to_the_related_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $guardian = User::query()->where('role', UserRole::Guardian)->firstOrFail();
        $athlete = $guardian->guardianAthletes()->with('teams.coaches')->firstOrFail();
        $coach = $athlete->teams->first()->coaches->first();
        $admin = User::query()->where('role', UserRole::ClubAdmin)->firstOrFail();
        $athleteUser = User::query()->where('role', UserRole::Athlete)->firstOrFail();

        $this->actingAs($guardian)->post(route('messages.store'), [
            'athlete_id' => $athlete->id,
            'channel' => 'coach',
            'coach_id' => $coach->id,
            'body' => 'پیام خصوصی اولیا برای مربی',
        ])->assertRedirect();
        $coachThread = ChatThread::query()->where('channel', 'coach')->firstOrFail();

        $this->actingAs($guardian)->get(route('messages.show', $coachThread))->assertOk();
        $this->actingAs($coach)->get(route('messages.show', $coachThread))->assertOk();
        $this->actingAs($admin)->get(route('messages.show', $coachThread))->assertNotFound();
        $this->actingAs($athleteUser)->get(route('messages.show', $coachThread))->assertNotFound();

        $this->actingAs($guardian)->post(route('messages.store'), [
            'athlete_id' => $athlete->id,
            'channel' => 'management',
            'body' => 'پیام خصوصی اولیا برای سرپرستی',
        ])->assertRedirect();
        $managementThread = ChatThread::query()->where('channel', 'management')->firstOrFail();

        $this->actingAs($guardian)->get(route('messages.show', $managementThread))->assertOk();
        $this->actingAs($admin)->get(route('messages.show', $managementThread))->assertOk();
        $this->actingAs($coach)->get(route('messages.show', $managementThread))->assertNotFound();
        $this->actingAs($athleteUser)->get(route('messages.show', $managementThread))->assertNotFound();

        $this->actingAs($admin)->post(route('messages.store'), [
            'athlete_id' => $athlete->id,
            'channel' => 'management',
            'participant_type' => 'athlete',
            'body' => 'پیام مستقیم مدیر برای بازیکن',
        ])->assertRedirect();
        $athleteThread = ChatThread::query()->where('participant_type', 'athlete')->firstOrFail();

        $this->actingAs($admin)->get(route('messages.show', $athleteThread))->assertOk();
        $this->actingAs($athleteUser)->get(route('messages.show', $athleteThread))->assertOk();
        $this->actingAs($guardian)->get(route('messages.show', $athleteThread))->assertNotFound();
        $this->actingAs($coach)->get(route('messages.show', $athleteThread))->assertNotFound();

        $this->actingAs($admin)->post(route('messages.store'), [
            'athlete_id' => $athlete->id,
            'channel' => 'management',
            'participant_type' => 'guardian',
            'guardian_id' => $guardian->id,
            'body' => 'پیام مستقیم مدیر برای ولی',
        ])->assertRedirect();
        $this->assertTrue($managementThread->messages()->where('body', 'پیام مستقیم مدیر برای ولی')->exists());

        $this->actingAs($admin)->post(route('messages.store'), [
            'channel' => 'management',
            'participant_type' => 'coach',
            'coach_id' => $coach->id,
            'body' => 'پیام مستقیم مدیر برای مربی',
        ])->assertRedirect();
        $adminCoachThread = ChatThread::query()->where('participant_type', 'coach')->firstOrFail();
        $this->actingAs($admin)->get(route('messages.show', $adminCoachThread))->assertOk();
        $this->actingAs($coach)->get(route('messages.show', $adminCoachThread))->assertOk();
        $this->actingAs($guardian)->get(route('messages.show', $adminCoachThread))->assertNotFound();
        $this->actingAs($athleteUser)->get(route('messages.show', $adminCoachThread))->assertNotFound();

        $this->actingAs($coach)->post(route('messages.store'), [
            'athlete_id' => $athlete->id,
            'channel' => 'coach',
            'participant_type' => 'athlete',
            'body' => 'پیام مربی برای شاگرد خودش',
        ])->assertRedirect();
        $coachAthleteThread = ChatThread::query()->where('channel', 'coach')->where('participant_type', 'athlete')->firstOrFail();
        $this->actingAs($coach)->get(route('messages.show', $coachAthleteThread))->assertOk();
        $this->actingAs($athleteUser)->get(route('messages.show', $coachAthleteThread))->assertOk();
        $this->actingAs($guardian)->get(route('messages.show', $coachAthleteThread))->assertNotFound();
        $this->actingAs($admin)->get(route('messages.show', $coachAthleteThread))->assertNotFound();
    }
}
