<?php

namespace App\Http\Middleware;

use App\Models\Athlete;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePendingAthleteRegistration
{
    public function handle(Request $request, Closure $next): Response
    {
        $athlete = Athlete::find($request->session()->get('athlete_registration_id'));
        if (! $athlete || ! $athlete->registrationIncomplete() || $athlete->is_active) {
            $request->session()->forget('athlete_registration_id');

            return redirect()->route('login', ['role' => 'athlete'])
                ->with('success', 'برای ورود یا ادامه ثبت‌نام، شماره همراه و رمز عبور خود را وارد کنید.');
        }
        $request->attributes->set('registrationAthlete', $athlete);

        return $next($request);
    }
}
