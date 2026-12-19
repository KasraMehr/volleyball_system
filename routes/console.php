<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Enums\UserRole;
use App\Models\Club;
use App\Models\User;
use App\Support\IranianMobile;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:bootstrap-admin', function (): int {
    if (Club::query()->exists() || User::query()->exists()) {
        $this->error('Initial setup is only available on an empty database.');

        return 1;
    }

    $data = [
        'club_name' => $this->ask('Club name'),
        'admin_name' => $this->ask('Admin name'),
        'email' => $this->ask('Admin email'),
        'phone' => IranianMobile::normalize($this->ask('Admin mobile number')),
        'password' => $this->secret('Password (at least 12 characters)'),
        'password_confirmation' => $this->secret('Repeat password'),
    ];

    $validation = Validator::make($data, [
        'club_name' => ['required', 'string', 'max:255'],
        'admin_name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'phone' => ['required', 'regex:/^09[0-9]{9}$/', 'unique:users,phone'],
        'password' => ['required', 'string', 'min:12', 'confirmed'],
    ]);

    if ($validation->fails()) {
        $this->error($validation->errors()->first());

        return 1;
    }

    DB::transaction(function () use ($data): void {
        $club = Club::query()->create([
            'name' => $data['club_name'],
            'status' => 'active',
        ]);

        User::query()->create([
            'club_id' => $club->id,
            'name' => $data['admin_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'role' => UserRole::ClubAdmin,
            'is_active' => true,
            'password' => $data['password'],
        ]);
    });

    $this->info('Club and admin account created.');

    return 0;
})->purpose('Create the first club and admin account on an empty database');

Artisan::command('app:bootstrap-system-admin', function (): int {
    if (User::query()->where('role', UserRole::SystemAdmin)->exists()) {
        $this->error('A system administrator already exists.');
        return 1;
    }

    $data = [
        'name' => $this->ask('System administrator name'),
        'phone' => IranianMobile::normalize($this->ask('Mobile number')),
        'password' => $this->secret('Password (at least 12 characters)'),
        'password_confirmation' => $this->secret('Repeat password'),
    ];
    $validation = Validator::make($data, [
        'name' => ['required', 'string', 'max:255'],
        'phone' => ['required', 'regex:/^09[0-9]{9}$/', 'unique:users,phone'],
        'password' => ['required', 'string', 'min:12', 'confirmed'],
    ]);
    if ($validation->fails()) {
        $this->error($validation->errors()->first());
        return 1;
    }

    User::query()->create([
        'club_id' => null,
        'name' => $data['name'],
        'phone' => $data['phone'],
        'email' => null,
        'role' => UserRole::SystemAdmin,
        'is_active' => true,
        'password' => $data['password'],
    ]);
    $this->info('System administrator created.');
    return 0;
})->purpose('Create the first system administrator securely');

Artisan::command('app:set-login-phone {email}', function (string $email): int {
    $user = User::query()->where('email', $email)->first();
    if (! $user) {
        $this->error('Account not found.');
        return 1;
    }

    $phone = IranianMobile::normalize($this->ask('Login mobile number'));
    $validation = Validator::make(['phone' => $phone], [
        'phone' => ['required', 'regex:/^09[0-9]{9}$/', \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($user)],
    ]);
    if ($validation->fails()) {
        $this->error($validation->errors()->first());
        return 1;
    }

    $user->update(['phone' => $phone]);
    $user->athleteProfile?->update(['phone' => $phone]);
    $this->info('Login mobile number updated.');
    return 0;
})->purpose('Set a login mobile number for an existing account');
