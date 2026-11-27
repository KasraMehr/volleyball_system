<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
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
        $demoEmails = [
            'athlete' => 'athlete@volleyball.ir',
            'coach' => 'coach@volleyball.ir',
            'club_admin' => 'admin@volleyball.ir',
            'guardian' => 'parent@volleyball.ir',
        ];

        return Inertia::render('Auth/Login', [
            'selectedRole' => $selectedRole,
            'demoAccount' => config('app.env') === 'local' ? [
                'email' => $demoEmails[$selectedRole] ?? 'admin@volleyball.ir',
                'password' => 'password',
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'ایمیل یا رمز عبور صحیح نیست.',
            ]);
        }

        if (! $request->user()->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'این حساب کاربری غیرفعال شده است.',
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
