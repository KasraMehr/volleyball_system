<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\User;
use App\Support\IranianMobile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()
            ->where('club_id', $request->user()->club_id)
            ->with(['assignedTeams:id,name', 'athleteProfile'])
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where(function ($nested) use ($search): void {
                $nested->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->when($request->string('role')->toString(), fn ($query, $role) => $query->where('role', $role))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'is_active' => $user->is_active,
                'can_toggle' => ! $user->is($request->user()) && ! ($user->athleteProfile?->registrationIncomplete() ?? false),
                'registration_status' => $user->athleteProfile?->registration_status,
                'athlete_id' => $user->athleteProfile?->id,
                'teams' => $user->assignedTeams->pluck('name'),
            ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'roles' => array_values(array_filter(UserRole::options(), fn (array $role) => $role['value'] !== UserRole::SystemAdmin->value)),
            'teams' => Team::query()->where('club_id', $request->user()->club_id)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['search', 'role']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => IranianMobile::normalize($request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['required', 'regex:/^09[0-9]{9}$/', 'unique:users,phone'],
            'role' => ['required', Rule::in([UserRole::ClubAdmin->value, UserRole::Finance->value, UserRole::Coach->value, UserRole::Athlete->value, UserRole::Guardian->value])],
            'password' => ['required', Password::min(8)],
            'team_ids' => ['array'],
            'team_ids.*' => ['integer', 'exists:teams,id'],
        ]);

        $user = User::create([
            ...collect($data)->except('team_ids')->all(),
            'club_id' => $request->user()->club_id,
            'is_active' => true,
        ]);

        if ($user->role === UserRole::Coach) {
            $allowedTeamIds = Team::query()->where('club_id', $request->user()->club_id)->whereKey($data['team_ids'] ?? [])->pluck('id');
            $user->assignedTeams()->sync($allowedTeamIds);
        }

        return back()->with('success', 'حساب کاربری با موفقیت ایجاد شد.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->club_id === $request->user()->club_id, 404);
        abort_if($user->is($request->user()), 422, 'امکان غیرفعال‌کردن حساب خودتان وجود ندارد.');

        $active = ! $user->is_active;
        abort_if($active && $user->athleteProfile?->registrationIncomplete(), 422, 'ورزشکار باید ابتدا ارسال مدارک و ثبت‌نام را تکمیل کند.');
        $user->update(['is_active' => $active]);
        if ($user->role === UserRole::Athlete) {
            $user->athleteProfile?->update(['is_active' => $active]);
        }

        return back()->with('success', 'وضعیت حساب کاربری تغییر کرد.');
    }

    public function updatePhone(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->club_id === $request->user()->club_id, 404);
        $request->merge(['phone' => IranianMobile::normalize($request->input('phone'))]);
        $data = $request->validate([
            'phone' => ['required', 'regex:/^09[0-9]{9}$/', Rule::unique('users', 'phone')->ignore($user)],
        ]);

        $user->update($data);
        if ($user->role === UserRole::Athlete) {
            $user->athleteProfile?->update(['phone' => $data['phone']]);
        }

        return back()->with('success', 'شماره همراه حساب به‌روزرسانی شد.');
    }
}
