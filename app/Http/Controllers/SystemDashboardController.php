<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\Club;
use App\Models\Team;
use App\Models\TrainingSession;
use Inertia\Inertia;
use Inertia\Response;

class SystemDashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('System/Dashboard', [
            'stats' => [
                'clubs' => Club::query()->count(),
                'active_clubs' => Club::query()->where('status', 'active')->count(),
                'athletes' => Athlete::query()->where('is_active', true)->count(),
                'teams' => Team::query()->where('is_active', true)->count(),
                'sessions_this_month' => TrainingSession::query()->whereBetween('session_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
            ],
            'recentClubs' => Club::query()->latest()->limit(5)->withCount(['athletes', 'teams'])->get(['id', 'name', 'city', 'status', 'created_at']),
        ]);
    }
}
