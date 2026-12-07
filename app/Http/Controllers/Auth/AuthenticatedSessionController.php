<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\IranianMobile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): Response
    {
        $role = $request->query('role');
        $selectedRole = in_array($role, ['athlete', 'coach', 'club_admin', 'guardian'], true) ? $role : null;
        return Inertia::render('Auth/Login', [
            'selectedRole' => $selectedRole,
            'demoAccount' => config('app.env') === 'local' ? [
                'phone' => match ($selectedRole) {
                    'athlete' => '09120000005', 'coach' => '09120000002',
                    'guardian' => '09120000006', default => '09120000000',
                },
                'password' => 'password',
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => IranianMobile::normalize($request->input('phone'))]);
        $credentials = $request->validate([
            'phone' => ['required', 'regex:/^09[0-9]{9}$/'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'phone' => 'شماره همراه یا رمز عبور صحیح نیست، یا حساب هنوز تأیید نشده است.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
