<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\User;
use App\Enums\UserRole;
use App\Support\IranianMobile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class SystemClubController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('System/Clubs', [
            'clubs' => Club::query()->withCount(['athletes', 'teams', 'users'])->orderBy('name')
                ->with(['users' => fn ($query) => $query->where('role', UserRole::ClubAdmin)->orderBy('name')->select('id', 'club_id', 'name', 'phone')])
                ->get(['id', 'name', 'province', 'city', 'phone', 'email', 'address', 'status']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Club::query()->create($this->validated($request) + ['status' => 'active']);

        return back()->with('success', 'باشگاه ثبت شد. برای پذیرش ورزشکار، مربی و تیم فعال آن را ایجاد کنید.');
    }

    public function update(Request $request, Club $club): RedirectResponse
    {
        $club->update($this->validated($request));

        return back()->with('success', 'اطلاعات باشگاه به‌روزرسانی شد.');
    }

    public function status(Request $request, Club $club): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive'])]]);
        $club->update($data);

        return back()->with('success', $data['status'] === 'active' ? 'ثبت‌نام در باشگاه فعال شد.' : 'ثبت‌نام جدید در باشگاه متوقف شد.');
    }

    public function storeAdmin(Request $request, Club $club): RedirectResponse
    {
        $request->merge(['phone' => IranianMobile::normalize($request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^09[0-9]{9}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        User::query()->create([
            'club_id' => $club->id,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => null,
            'password' => $data['password'],
            'role' => UserRole::ClubAdmin,
            'is_active' => true,
        ]);

        return back()->with('success', 'مدیر باشگاه ایجاد شد. اطلاعات ورود را به‌صورت امن در اختیار او بگذارید.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'province' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:15'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
