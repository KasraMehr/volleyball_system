<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingSessionNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_club_admin_can_create_the_next_numbered_session_with_attendance_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', UserRole::ClubAdmin)->firstOrFail();
        $team = Team::query()->withCount('athletes')->firstOrFail();
        $venue = Venue::query()->where('club_id', $admin->club_id)->firstOrFail();
        $nextNumber = ((int) TrainingSession::query()->where('team_id', $team->id)->max('session_number')) + 1;

        $response = $this->actingAs($admin)->post(route('attendance.store'), [
            'team_id' => $team->id,
            'session_number' => $nextNumber,
            'session_date' => '2026-11-15',
            'starts_at' => '17:30',
            'ends_at' => '19:00',
            'location' => $venue->name,
            'notes' => null,
        ]);

        $session = TrainingSession::query()->where('team_id', $team->id)->where('session_number', $nextNumber)->firstOrFail();
        $response->assertRedirect(route('attendance.show', $session));
        $this->assertSame('جلسه '.$nextNumber, $session->title);
        $this->assertSame($team->athletes_count, $session->attendanceRecords()->count());

        $this->actingAs($admin)->post(route('attendance.store'), [
            'team_id' => $team->id,
            'session_number' => $nextNumber,
            'session_date' => '2026-11-16',
            'starts_at' => '17:30',
            'ends_at' => '19:00',
            'location' => $venue->name,
        ])->assertSessionHasErrors('session_number');
    }

    public function test_one_player_attendance_can_be_edited_without_changing_other_players(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', UserRole::ClubAdmin)->firstOrFail();
        $session = TrainingSession::query()->whereHas('attendanceRecords', fn ($query) => $query, '>=', 2)
            ->with('attendanceRecords')->firstOrFail();
        $selected = $session->attendanceRecords[0];
        $other = $session->attendanceRecords[1];
        $otherStatus = $other->status;
        $newStatus = $selected->status === 'absent' ? 'present' : 'absent';

        $this->actingAs($admin)->put(route('attendance.mark', $session), [
            'records' => [[
                'athlete_id' => $selected->athlete_id,
                'status' => $newStatus,
                'arrival_time' => null,
                'note' => 'ویرایش مستقل',
            ]],
        ])->assertRedirect();

        $this->assertSame($newStatus, $selected->fresh()->status);
        $this->assertSame('ویرایش مستقل', $selected->fresh()->note);
        $this->assertSame($otherStatus, $other->fresh()->status);

        $allPresent = $session->attendanceRecords()->get()->map(fn ($record) => [
            'athlete_id' => $record->athlete_id,
            'status' => 'present',
            'arrival_time' => null,
            'note' => $record->note,
        ])->all();
        $this->actingAs($admin)->put(route('attendance.mark', $session), ['records' => $allPresent])->assertRedirect();
        $this->assertFalse($session->attendanceRecords()->where('status', '!=', 'present')->exists());
    }
}
