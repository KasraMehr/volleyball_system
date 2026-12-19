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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private User $coach;
    private User $admin;
    private Athlete $athlete;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $club = Club::create(['name' => 'باشگاه تست', 'status' => 'active']);
        $this->coach = User::create(['club_id' => $club->id, 'name' => 'مربی', 'phone' => '09121111111', 'role' => UserRole::Coach, 'password' => 'password123', 'is_active' => true]);
        $this->admin = User::create(['club_id' => $club->id, 'name' => 'مدیر', 'phone' => '09122222222', 'role' => UserRole::ClubAdmin, 'password' => 'password123', 'is_active' => true]);
        $team = Team::create(['club_id' => $club->id, 'name' => 'نوجوانان', 'code' => 'boys', 'gender' => 'male', 'age_group' => 'نوجوانان', 'is_active' => true]);
        $this->coach->assignedTeams()->attach($team->id);
        $this->post(route('athlete.register.store'), [
            'first_name' => 'علی', 'last_name' => 'رضایی', 'phone' => '09123333333',
            'birth_date' => '2010-01-01', 'gender' => 'male', 'club_id' => $club->id, 'coach_id' => $this->coach->id,
            'team_id' => $team->id, 'password' => 'strongPassword123', 'password_confirmation' => 'strongPassword123',
        ])->assertRedirect(route('athlete.register.documents'));
        $this->athlete = Athlete::firstOrFail();
    }

    private function files(): array
    {
        return [
            'portrait' => UploadedFile::fake()->image('portrait.jpg'),
            'sports_insurance' => UploadedFile::fake()->create('insurance.pdf', 20, 'application/pdf'),
            'identity' => UploadedFile::fake()->image('identity.png'),
        ];
    }

    public function test_steps_cannot_be_skipped_and_incomplete_accounts_cannot_be_activated(): void
    {
        $this->assertGuest();
        $this->get(route('athlete.register'))->assertRedirect(route('athlete.register.documents'));
        $this->get(route('athlete.register.documents'))->assertInertia(fn (Assert $page) => $page->component('Auth/RegistrationDocuments')->has('documents', 0));
        $this->get(route('athlete.register.payment'))->assertRedirect(route('athlete.register.documents'));
        $this->post(route('athlete.register.complete'))->assertRedirect(route('athlete.register.documents'));
        $this->post(route('athlete.register.documents.store'))->assertSessionHasErrors(['portrait', 'sports_insurance', 'identity']);
        $this->assertSame('documents', $this->athlete->fresh()->registration_status);
        $this->actingAs($this->admin)->patch(route('athletes.toggle', $this->athlete))->assertStatus(422);
        $this->patch(route('users.toggle', $this->athlete->user))->assertStatus(422);
        $this->assertFalse($this->athlete->fresh()->is_active);
        $this->assertFalse($this->athlete->user->fresh()->is_active);
    }

    public function test_private_documents_survive_reload_and_replacement_and_zero_fee_creates_no_payment(): void
    {
        $this->post(route('athlete.register.documents.store'), $this->files())->assertRedirect(route('athlete.register.payment'));
        $this->assertDatabaseCount('athlete_documents', 3);
        $old = $this->athlete->documents()->where('kind', 'portrait')->firstOrFail();
        Storage::disk('local')->assertExists($old->path);
        Storage::disk('public')->assertMissing($old->path);
        $this->get(route('athlete-documents.download', $old))->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->get(route('athlete.register.documents'))->assertInertia(fn (Assert $page) => $page->has('documents', 3)->missing('documents.0.path'));
        $this->post(route('athlete.register.documents.store'), ['portrait' => UploadedFile::fake()->image('new.jpg')])->assertRedirect(route('athlete.register.payment'));
        Storage::disk('local')->assertMissing($old->path);
        Storage::disk('local')->assertExists($old->fresh()->path);
        $this->assertDatabaseCount('athlete_documents', 3);
        $this->get(route('athlete.register.payment'))->assertInertia(fn (Assert $page) => $page->component('Auth/RegistrationPayment')->where('amount', 0));
        $this->post(route('athlete.register.complete'), ['amount' => 99999, 'is_active' => true])->assertRedirect(route('athlete'));
        $submitted = $this->athlete->fresh();
        $this->assertSame('completed', $submitted->registration_status);
        $this->assertNotNull($submitted->registration_submitted_at);
        $this->assertTrue($submitted->is_active);
        $this->assertTrue($submitted->user->is_active);
        $this->assertAuthenticatedAs($submitted->user);
        $this->get(route('athlete-documents.download', $old))->assertOk();
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('athlete.register.complete'))->assertRedirect(route('login', ['role' => 'athlete']));
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('athletes', 1);
        $this->get(route('athlete-documents.download', $old))->assertNotFound();
        $this->assertTrue($submitted->fresh()->is_active);
    }

    public function test_invalid_or_oversized_files_are_rejected_without_overwriting_saved_documents(): void
    {
        $this->post(route('athlete.register.documents.store'), [
            'portrait' => UploadedFile::fake()->create('portrait.pdf', 20, 'application/pdf'),
            'sports_insurance' => UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'),
            'identity' => UploadedFile::fake()->create('script.php', 20, 'text/plain'),
        ])->assertSessionHasErrors(['portrait', 'sports_insurance', 'identity']);
        $this->assertDatabaseCount('athlete_documents', 0);
        $this->post(route('athlete.register.documents.store'), $this->files())->assertRedirect(route('athlete.register.payment'));
        $old = $this->athlete->documents()->where('kind', 'identity')->firstOrFail();
        $this->post(route('athlete.register.documents.store'), ['identity' => UploadedFile::fake()->create('bad.svg', 20, 'image/svg+xml')])->assertSessionHasErrors('identity');
        $this->assertSame($old->path, $old->fresh()->path);
        Storage::disk('local')->assertExists($old->path);
    }

    public function test_registration_can_be_resumed_with_credentials_without_dashboard_access(): void
    {
        $this->flushSession();
        $this->get(route('athlete.register.documents'))->assertRedirect(route('login', ['role' => 'athlete']));
        $this->post(route('athlete.register.complete'))->assertRedirect(route('login', ['role' => 'athlete']));
        $this->post(route('login.store'), ['phone' => '09123333333', 'password' => 'wrong'])->assertSessionHasErrors('phone');
        $this->post(route('login.store'), ['phone' => '09123333333', 'password' => 'strongPassword123'])->assertRedirect(route('athlete.register.documents'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('athlete.register.documents.store'), $this->files())->assertRedirect(route('athlete.register.payment'));
        $this->flushSession();
        $this->post(route('login.store'), ['phone' => '09123333333', 'password' => 'strongPassword123'])->assertRedirect(route('athlete.register.payment'));
        $this->assertGuest();
    }

    public function test_documents_are_visible_only_to_owner_and_same_club_admin(): void
    {
        $this->post(route('athlete.register.documents.store'), $this->files())->assertRedirect(route('athlete.register.payment'));
        $document = $this->athlete->documents()->firstOrFail();
        $url = route('athlete-documents.download', $document);
        $this->flushSession();
        $this->get($url)->assertNotFound();
        $this->get($url.'?athlete_registration_id='.$this->athlete->id)->assertNotFound();
        $this->withSession(['athlete_registration_id' => $this->athlete->id + 1])->get($url)->assertNotFound();
        $this->flushSession();
        $this->actingAs($this->coach)->get($url)->assertNotFound();
        $this->get(route('athletes.show', $this->athlete))->assertInertia(fn (Assert $page) => $page->has('documents', 0));
        foreach ([UserRole::Finance, UserRole::Guardian, UserRole::Athlete] as $role) {
            $user = User::create(['club_id' => $this->admin->club_id, 'name' => 'کاربر', 'role' => $role, 'password' => 'password123', 'is_active' => true]);
            $this->actingAs($user)->get($url)->assertNotFound();
        }
        $otherClub = Club::create(['name' => 'باشگاه دیگر', 'status' => 'active']);
        $otherAdmin = User::create(['club_id' => $otherClub->id, 'name' => 'مدیر دیگر', 'role' => UserRole::ClubAdmin, 'password' => 'password123', 'is_active' => true]);
        $this->actingAs($otherAdmin)->get($url)->assertNotFound();
        $this->actingAs($this->admin)->get($url)->assertOk();
        $this->get(route('athletes.show', $this->athlete))->assertInertia(fn (Assert $page) => $page->has('documents', 3));
        $owner = $this->athlete->user;
        $this->actingAs($owner)->get($url)->assertNotFound();
        $owner->update(['is_active' => true]);
        $this->actingAs($owner)->get($url)->assertOk();
    }
}
