<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Team;
use App\Models\User;
use App\Support\IranianMobile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AthleteRegistrationController extends Controller
{
    public function create(): Response
    {
        $coaches = User::query()
            ->where('role', UserRole::Coach)
            ->where('is_active', true)
            ->whereHas('club', fn (Builder $query) => $query->where('status', 'active'))
            ->whereHas('assignedTeams', fn (Builder $query) => $query->where('teams.is_active', true))
            ->with(['club:id,name', 'assignedTeams' => fn ($query) => $query->where('teams.is_active', true)->select('teams.id', 'teams.name', 'teams.gender', 'teams.club_id')])
            ->orderBy('name')
            ->get()
            ->map(fn (User $coach) => [
                'id' => $coach->id,
                'name' => $coach->name,
                'club' => $coach->club->name,
                'teams' => $coach->assignedTeams->map(fn (Team $team) => [
                    'id' => $team->id, 'name' => $team->name, 'gender' => $team->gender,
                ]),
            ]);

        return Inertia::render('Auth/RegisterAthlete', ['coaches' => $coaches]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => IranianMobile::normalize($request->input('phone'))]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'regex:/^09[0-9]{9}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'coach_id' => ['required', 'integer'],
            'team_id' => ['required', 'integer'],
        ]);

        $coach = User::query()
            ->whereKey($data['coach_id'])
            ->where('role', UserRole::Coach)
            ->where('is_active', true)
            ->whereHas('club', fn (Builder $query) => $query->where('status', 'active'))
            ->first();

        $team = $coach ? $coach->assignedTeams()->whereKey($data['team_id'])
            ->where('teams.club_id', $coach->club_id)
            ->where('teams.is_active', true)
            ->whereIn('teams.gender', [$data['gender'], 'mixed'])
            ->first() : null;

        if (! $team) {
            throw ValidationException::withMessages(['team_id' => 'تیم انتخاب‌شده برای این مربی و گروه معتبر نیست.']);
        }

        if (Athlete::query()->where('club_id', $coach->club_id)->where('phone', $data['phone'])->exists()) {
            throw ValidationException::withMessages(['phone' => 'این شماره در پرونده ورزشکاران باشگاه وجود دارد؛ برای اتصال حساب با مدیر باشگاه تماس بگیرید.']);
        }

        DB::transaction(function () use ($data, $coach, $team): void {
            $user = User::create([
                'club_id' => $coach->club_id,
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'email' => null,
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => UserRole::Athlete,
                'is_active' => false,
            ]);

            $athlete = Athlete::create([
                'club_id' => $coach->club_id,
                'user_id' => $user->id,
                'membership_number' => 'VB-'.Str::upper(Str::random(16)),
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'is_active' => false,
            ]);

            $athlete->teams()->attach($team->id, ['joined_at' => today()->toDateString(), 'is_active' => true]);
        });

        return redirect()->route('login', ['role' => 'athlete'])
            ->with('success', 'ثبت‌نام انجام شد. پس از تأیید مدیر باشگاه می‌توانید وارد شوید.');
    }
}
