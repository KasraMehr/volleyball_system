<?php

namespace App\Http\Controllers;

use App\Models\Club;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemReportController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $clubs = $this->rows($from, $to);

        return Inertia::render('System/Reports', [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'summary' => [
                'clubs' => $clubs->count(),
                'registrations' => $clubs->sum('registrations'),
                'sessions' => $clubs->sum('sessions'),
                'collected' => $clubs->sum('collected'),
            ],
            'clubs' => $clubs,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $clubs = $this->rows($from, $to);
        $filename = 'club-report-'.$from->toDateString().'-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($clubs): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['باشگاه', 'وضعیت', 'ورزشکاران فعال', 'تیم‌های فعال', 'ثبت‌نام در بازه', 'جلسات در بازه', 'دریافتی در بازه (تومان)']);
            foreach ($clubs as $club) {
                fputcsv($output, [
                    $this->safeCsvText($club['name']), $club['status'] === 'active' ? 'فعال' : 'غیرفعال',
                    $club['athletes'], $club['teams'], $club['registrations'], $club['sessions'], $club['collected'],
                ]);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = CarbonImmutable::parse($data['from'] ?? now()->startOfMonth()->toDateString());
        $to = CarbonImmutable::parse($data['to'] ?? now()->toDateString());
        if ($from->greaterThan($to) || $from->diffInDays($to) > 366) {
            throw \Illuminate\Validation\ValidationException::withMessages(['from' => 'بازه گزارش باید معتبر و حداکثر یک سال باشد.']);
        }
        return [$from, $to];
    }

    private function rows(CarbonImmutable $from, CarbonImmutable $to): \Illuminate\Support\Collection
    {
        return Club::query()
            ->withCount([
                'athletes as athletes_count' => fn ($query) => $query->where('is_active', true),
                'teams as teams_count' => fn ($query) => $query->where('is_active', true),
                'athletes as registrations_count' => fn ($query) => $query->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]),
                'trainingSessions as sessions_count' => fn ($query) => $query->whereBetween('session_date', [$from->toDateString(), $to->toDateString()]),
            ])
            ->withSum(['payments as collected_amount' => fn ($query) => $query->where('status', 'successful')->whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])], 'amount')
            ->orderBy('name')->get(['id', 'name', 'city', 'status'])
            ->map(fn (Club $club) => [
                'id' => $club->id,
                'name' => $club->name,
                'city' => $club->city,
                'status' => $club->status,
                'athletes' => (int) $club->athletes_count,
                'teams' => (int) $club->teams_count,
                'registrations' => (int) $club->registrations_count,
                'sessions' => (int) $club->sessions_count,
                'collected' => (int) ($club->collected_amount ?? 0),
            ]);
    }

    private function safeCsvText(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'".$value : $value;
    }
}
