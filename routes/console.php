<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Enums\UserRole;
use App\Models\Club;
use App\Models\User;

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
        'password' => $this->secret('Password (at least 12 characters)'),
        'password_confirmation' => $this->secret('Repeat password'),
    ];

    $validation = Validator::make($data, [
        'club_name' => ['required', 'string', 'max:255'],
        'admin_name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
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
            'role' => UserRole::ClubAdmin,
            'is_active' => true,
            'password' => $data['password'],
        ]);
    });

    $this->info('Club and admin account created.');

    return 0;
})->purpose('Create the first club and admin account on an empty database');
