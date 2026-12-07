<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_setup_creates_only_a_club_and_admin_with_a_hashed_password(): void
    {
        $this->artisan('app:bootstrap-admin')
            ->expectsQuestion('Club name', 'باشگاه والیبال')
            ->expectsQuestion('Admin name', 'مدیر باشگاه')
            ->expectsQuestion('Admin email', 'manager@example.com')
            ->expectsQuestion('Admin mobile number', '09123456789')
            ->expectsQuestion('Password (at least 12 characters)', 'A-strong-password-2026')
            ->expectsQuestion('Repeat password', 'A-strong-password-2026')
            ->assertExitCode(0);

        $this->assertSame(1, Club::query()->count());
        $this->assertSame(1, User::query()->count());
        $admin = User::query()->firstOrFail();
        $this->assertSame(UserRole::ClubAdmin, $admin->role);
        $this->assertSame('09123456789', $admin->phone);
        $this->assertTrue(Hash::check('A-strong-password-2026', $admin->password));
        $this->assertNotSame('A-strong-password-2026', $admin->password);

        $this->artisan('app:bootstrap-admin')->assertExitCode(1);
        $this->assertSame(1, User::query()->count());
    }
}
