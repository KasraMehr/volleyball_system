<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\AttendanceRecord;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PerformanceAssessment;
use App\Models\Team;
use App\Models\TrainingSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $teams = $this->availableTeams($request);
        $teamIds = $this->selectedTeamIds($request, $teams);
        $user = $request->user();
        $canAttendance = $user->hasRole(UserRole::ClubAdmin, UserRole::Coach);
        $canFinance = $user->hasRole(UserRole::ClubAdmin, UserRole::Finance);
        $canPerformance = $user->hasRole(UserRole::ClubAdmin, UserRole::Coach);

        $attendance = $canAttendance ? $this->attendanceSummary($user->club_id, $teamIds, $from, $to) : null;
        $finance = $canFinance ? $this->financeSummary($user->club_id, $teamIds, $from, $to) : null;
        $performance = $canPerformance ? $this->performanceSummary($user->club_id, $teamIds, $from, $to) : null;
        $athletes = $this->athleteScope($user->club_id, $teams->pluck('id')->map(fn ($id) => (int) $id)->all())
            ->with('teams:id,name')->orderBy('last_name')->orderBy('first_name')->get();

        return Inertia::render('Reports/Index', [
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'team' => $request->integer('team') ?: null],
            'teams' => $teams->map(fn (Team $team) => ['id' => $team->id, 'name' => $team->name]),
            'athletes' => $athletes->map(fn (Athlete $athlete) => [
                'id' => $athlete->id,
                'name' => $athlete->full_name,
                'membership_number' => $athlete->membership_number,
                'team' => $athlete->teams->first()?->name,
            ]),
            'permissions' => ['attendance' => $canAttendance, 'finance' => $canFinance, 'performance' => $canPerformance],
            'summary' => ['attendance' => $attendance, 'finance' => $finance, 'performance' => $performance],
            'teamBreakdown' => $teams->filter(fn (Team $team) => in_array($team->id, $teamIds, true))->map(function (Team $team) use ($user, $from, $to, $canAttendance, $canFinance, $canPerformance): array {
                $attendance = $canAttendance ? $this->attendanceSummary($user->club_id, [$team->id], $from, $to) : null;
                $finance = $canFinance ? $this->financeSummary($user->club_id, [$team->id], $from, $to) : null;
                $performance = $canPerformance ? $this->performanceSummary($user->club_id, [$team->id], $from, $to) : null;

                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'athletes' => $team->athletes()->where('athletes.is_active', true)->count(),
                    'attendance_rate' => $attendance['rate'] ?? null,
                    'collected' => $finance['collected'] ?? null,
                    'outstanding' => $finance['outstanding'] ?? null,
                    'avg_jump' => $performance['avg_jump'] ?? null,
                    'assessments' => $performance['count'] ?? null,
                ];
            })->values(),
            'alerts' => [
                'unmarked_sessions' => $canAttendance ? TrainingSession::query()->where('club_id', $user->club_id)->whereIn('team_id', $teamIds)->whereBetween('session_date', [$from, $to])->where('status', 'scheduled')->whereDate('session_date', '<=', today())->count() : null,
                'overdue_invoices' => $canFinance ? $this->invoiceQuery($user->club_id, $teamIds)->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today())->count() : null,
                'stale_assessments' => $canPerformance ? $this->athleteScope($user->club_id, $teamIds)->where(fn (Builder $query) => $query->whereDoesntHave('performanceAssessments')->orWhereDoesntHave('performanceAssessments', fn (Builder $assessment) => $assessment->whereDate('assessment_date', '>=', today()->subDays(60))))->count() : null,
            ],
        ]);
    }

    public function athlete(Request $request, Athlete $athlete): Response
    {
        $report = $this->athleteReportData($request, $athlete);

        return Inertia::render('Reports/Athlete', [
            ...$report,
            'club' => $request->user()->club?->name,
            'generatedAt' => now()->format('Y-m-d H:i'),
        ]);
    }

    public function exportAthlete(Request $request, Athlete $athlete): StreamedResponse
    {
        $report = $this->athleteReportData($request, $athlete);
        $filename = 'athlete-'.$athlete->membership_number.'-'.today()->toDateString().'.csv';

        return response()->streamDownload(function () use ($report): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['گزارش اختصاصی بازیکن']);
            foreach ($report['profile'] as $label => $value) {
                fputcsv($stream, [$label, $value]);
            }
            fputcsv($stream, []);
            foreach ($report['sections'] as $section) {
                fputcsv($stream, [$section['title']]);
                fputcsv($stream, $section['headers']);
                foreach ($section['rows'] as $row) {
                    fputcsv($stream, $row);
                }
                fputcsv($stream, []);
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $report = $this->reportData($request, $type);
        $filename = "{$type}-report-".today()->toDateString().'.csv';

        return response()->streamDownload(function () use ($report): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $report['headers']);
            foreach ($report['rows'] as $row) {
                fputcsv($stream, array_values($row));
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request, string $type): Response
    {
        $report = $this->reportData($request, $type);

        return Inertia::render('Reports/Print', [
            ...$report,
            'club' => $request->user()->club?->name,
            'generatedAt' => now()->format('Y-m-d H:i'),
        ]);
    }

    private function reportData(Request $request, string $type): array
    {
        abort_unless(in_array($type, ['attendance', 'finance', 'performance'], true), 404);
        $user = $request->user();
        abort_if($type === 'finance' && ! $user->hasRole(UserRole::ClubAdmin, UserRole::Finance), 403);
        abort_if(in_array($type, ['attendance', 'performance'], true) && ! $user->hasRole(UserRole::ClubAdmin, UserRole::Coach), 403);

        [$from, $to] = $this->dateRange($request);
        $teamIds = $this->selectedTeamIds($request, $this->availableTeams($request));

        if ($type === 'attendance') {
            $headers = ['تاریخ', 'تیم', 'ورزشکار', 'وضعیت', 'ساعت ورود', 'یادداشت'];
            $statusLabels = ['present' => 'حاضر', 'late' => 'تاخیر', 'absent' => 'غایب', 'excused' => 'غیبت موجه', 'unmarked' => 'ثبت نشده'];
            $rows = AttendanceRecord::query()->with(['trainingSession.team:id,name', 'athlete:id,first_name,last_name'])
                ->whereHas('trainingSession', fn (Builder $query) => $query->where('club_id', $user->club_id)->whereIn('team_id', $teamIds)->whereBetween('session_date', [$from, $to]))
                ->get()->sortByDesc(fn (AttendanceRecord $record) => $record->trainingSession->session_date)
                ->map(fn (AttendanceRecord $record) => [
                    $record->trainingSession->session_date->format('Y-m-d'), $record->trainingSession->team->name,
                    $record->athlete->full_name, $statusLabels[$record->status] ?? $record->status,
                    $record->arrival_time ?: '—', $record->note ?: '—',
                ])->values();
            $title = 'گزارش حضور و غیاب';
        } elseif ($type === 'finance') {
            $headers = ['صورتحساب', 'ورزشکار', 'تیم', 'مبلغ قابل پرداخت', 'پرداخت شده', 'مانده', 'سررسید', 'وضعیت'];
            $rows = $this->invoiceQuery($user->club_id, $teamIds)->with(['athlete.teams:id,name'])
                ->withSum(['payments as paid_amount' => fn (Builder $query) => $query->where('status', 'successful')], 'amount')
                ->whereBetween('due_date', [$from, $to])->orderBy('due_date')->get()->map(function (Invoice $invoice): array {
                    $paid = (int) ($invoice->paid_amount ?? 0);
                    $payable = $invoice->payableAmount();
                    $status = $invoice->status !== 'paid' && $invoice->due_date->isPast() ? 'معوق' : match ($invoice->status) { 'paid' => 'تسویه', 'partial' => 'پرداخت ناقص', default => 'پرداخت نشده' };
                    return [$invoice->title, $invoice->athlete->full_name, $invoice->athlete->teams->first()?->name ?: '—', $payable, $paid, max(0, $payable - $paid), $invoice->due_date->format('Y-m-d'), $status];
                });
            $title = 'گزارش شهریه و پرداخت‌ها';
        } else {
            $headers = ['تاریخ', 'ورزشکار', 'تیم', 'قد', 'وزن', 'پرش عمودی', 'دسترسی اسپک', 'دسترسی دفاع', 'چابکی', 'ثبت‌کننده'];
            $rows = PerformanceAssessment::query()->with(['athlete.teams:id,name', 'recorder:id,name'])
                ->where('club_id', $user->club_id)->whereHas('athlete.teams', fn (Builder $query) => $query->whereIn('teams.id', $teamIds))
                ->whereBetween('assessment_date', [$from, $to])->orderByDesc('assessment_date')->get()->map(fn (PerformanceAssessment $assessment) => [
                    $assessment->assessment_date->format('Y-m-d'), $assessment->athlete->full_name, $assessment->athlete->teams->first()?->name ?: '—',
                    $assessment->height_cm ?: '—', $assessment->weight_kg ?: '—', $assessment->vertical_jump_cm ?: '—',
                    $assessment->spike_reach_cm ?: '—', $assessment->block_reach_cm ?: '—', $assessment->agility_seconds ?: '—', $assessment->recorder?->name ?: '—',
                ]);
            $title = 'گزارش رکوردهای ورزشی';
        }

        return ['type' => $type, 'title' => $title, 'headers' => $headers, 'rows' => $rows, 'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()]];
    }

    private function athleteReportData(Request $request, Athlete $athlete): array
    {
        $user = $request->user();
        $athlete = Athlete::query()->visibleTo($user)->where('club_id', $user->club_id)->whereKey($athlete->id)
            ->with('teams:id,name')->firstOrFail();
        [$from, $to] = $this->dateRange($request);
        $teamIds = $athlete->teams->pluck('id')->map(fn ($id) => (int) $id)->all();
        $canAttendance = $user->hasRole(UserRole::ClubAdmin, UserRole::Coach);
        $canFinance = $user->hasRole(UserRole::ClubAdmin, UserRole::Finance);
        $canPerformance = $user->hasRole(UserRole::ClubAdmin, UserRole::Coach);
        $sections = [];
        $summary = ['attendance' => null, 'finance' => null, 'performance' => null];

        if ($canAttendance) {
            $records = AttendanceRecord::query()->with('trainingSession.team:id,name')
                ->where('athlete_id', $athlete->id)
                ->whereHas('trainingSession', fn (Builder $query) => $query->where('club_id', $user->club_id)->whereIn('team_id', $teamIds)->whereBetween('session_date', [$from, $to]))
                ->get()->sortByDesc(fn (AttendanceRecord $record) => $record->trainingSession->session_date)->values();
            $marked = $records->where('status', '!=', 'unmarked')->count();
            $attended = $records->whereIn('status', ['present', 'late'])->count();
            $statusLabels = ['present' => 'حاضر', 'late' => 'تاخیر', 'absent' => 'غایب', 'excused' => 'غیبت موجه', 'unmarked' => 'ثبت نشده'];
            $summary['attendance'] = [
                'sessions' => $records->count(), 'present' => $records->where('status', 'present')->count(),
                'late' => $records->where('status', 'late')->count(), 'absent' => $records->where('status', 'absent')->count(),
                'excused' => $records->where('status', 'excused')->count(), 'rate' => $marked ? (int) round(($attended / $marked) * 100) : 0,
            ];
            $sections[] = [
                'key' => 'attendance', 'title' => 'حضور و غیاب',
                'headers' => ['تاریخ', 'تیم', 'جلسه', 'وضعیت', 'ساعت ورود', 'یادداشت'],
                'rows' => $records->map(fn (AttendanceRecord $record) => [
                    $record->trainingSession->session_date->format('Y-m-d'), $record->trainingSession->team->name,
                    $record->trainingSession->title, $statusLabels[$record->status] ?? $record->status,
                    $record->arrival_time ?: '—', $record->note ?: '—',
                ])->all(),
            ];
        }

        if ($canFinance) {
            $invoices = Invoice::query()->where('club_id', $user->club_id)->where('athlete_id', $athlete->id)
                ->withSum(['payments as paid_amount' => fn (Builder $query) => $query->where('status', 'successful')], 'amount')
                ->whereBetween('due_date', [$from, $to])->orderByDesc('due_date')->get();
            $charged = $invoices->sum(fn (Invoice $invoice) => $invoice->payableAmount());
            $paid = $invoices->sum(fn (Invoice $invoice) => (int) ($invoice->paid_amount ?? 0));
            $summary['finance'] = ['charged' => $charged, 'paid' => $paid, 'outstanding' => max(0, $charged - $paid)];
            $sections[] = [
                'key' => 'finance', 'title' => 'شهریه و پرداخت‌ها',
                'headers' => ['صورتحساب', 'مبلغ قابل پرداخت', 'پرداخت‌شده', 'مانده', 'سررسید', 'وضعیت'],
                'rows' => $invoices->map(function (Invoice $invoice): array {
                    $paid = (int) ($invoice->paid_amount ?? 0);
                    $payable = $invoice->payableAmount();
                    $status = $invoice->status !== 'paid' && $invoice->due_date->isPast() ? 'معوق' : match ($invoice->status) { 'paid' => 'تسویه', 'partial' => 'پرداخت ناقص', default => 'پرداخت نشده' };
                    return [$invoice->title, $payable, $paid, max(0, $payable - $paid), $invoice->due_date->format('Y-m-d'), $status];
                })->all(),
            ];
        }

        if ($canPerformance) {
            $assessments = PerformanceAssessment::query()->where('club_id', $user->club_id)->where('athlete_id', $athlete->id)
                ->with('recorder:id,name')->whereBetween('assessment_date', [$from, $to])->orderByDesc('assessment_date')->get();
            $latest = $assessments->first();
            $oldest = $assessments->last();
            $summary['performance'] = [
                'count' => $assessments->count(), 'latest_date' => $latest?->assessment_date?->format('Y-m-d'),
                'vertical_jump' => $latest?->vertical_jump_cm,
                'jump_change' => $latest && $oldest ? round((float) $latest->vertical_jump_cm - (float) $oldest->vertical_jump_cm, 1) : null,
            ];
            $sections[] = [
                'key' => 'performance', 'title' => 'رکوردهای ورزشی',
                'headers' => ['تاریخ', 'قد', 'وزن', 'پرش عمودی', 'دسترسی اسپک', 'دسترسی دفاع', 'چابکی', 'یادداشت مربی'],
                'rows' => $assessments->map(fn (PerformanceAssessment $assessment) => [
                    $assessment->assessment_date->format('Y-m-d'), $assessment->height_cm ?: '—', $assessment->weight_kg ?: '—',
                    $assessment->vertical_jump_cm ?: '—', $assessment->spike_reach_cm ?: '—', $assessment->block_reach_cm ?: '—',
                    $assessment->agility_seconds ?: '—', $assessment->coach_notes ?: '—',
                ])->all(),
            ];
        }

        return [
            'title' => 'گزارش اختصاصی '.$athlete->full_name,
            'profile' => [
                'نام بازیکن' => $athlete->full_name,
                'کد عضویت' => $athlete->membership_number,
                'تیم' => $athlete->teams->pluck('name')->join('، ') ?: '—',
                'پست' => $athlete->position ?: '—',
                'شماره پیراهن' => $athlete->jersey_number ?: '—',
                'تاریخ تولد' => $athlete->birth_date?->format('Y-m-d') ?: '—',
            ],
            'athlete' => ['id' => $athlete->id, 'name' => $athlete->full_name, 'membership_number' => $athlete->membership_number],
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'summary' => $summary,
            'sections' => $sections,
        ];
    }

    private function attendanceSummary(int $clubId, array $teamIds, Carbon $from, Carbon $to): array
    {
        $records = AttendanceRecord::query()->whereHas('trainingSession', fn (Builder $query) => $query->where('club_id', $clubId)->whereIn('team_id', $teamIds)->whereBetween('session_date', [$from, $to]));
        $marked = (clone $records)->where('status', '!=', 'unmarked')->count();
        $attended = (clone $records)->whereIn('status', ['present', 'late'])->count();
        return [
            'sessions' => TrainingSession::query()->where('club_id', $clubId)->whereIn('team_id', $teamIds)->whereBetween('session_date', [$from, $to])->count(),
            'marked' => $marked, 'present' => $attended,
            'absent' => (clone $records)->where('status', 'absent')->count(),
            'excused' => (clone $records)->where('status', 'excused')->count(),
            'rate' => $marked ? (int) round(($attended / $marked) * 100) : 0,
        ];
    }

    private function financeSummary(int $clubId, array $teamIds, Carbon $from, Carbon $to): array
    {
        $invoices = $this->invoiceQuery($clubId, $teamIds)->whereBetween('due_date', [$from, $to]);
        $charged = (int) (clone $invoices)->selectRaw('COALESCE(SUM(amount - discount), 0) AS total')->value('total');
        $collected = (int) Payment::query()->where('club_id', $clubId)->where('status', 'successful')->whereIn('athlete_id', $this->athleteScope($clubId, $teamIds)->select('athletes.id'))->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('amount');
        $allCharged = (int) $this->invoiceQuery($clubId, $teamIds)->selectRaw('COALESCE(SUM(amount - discount), 0) AS total')->value('total');
        $allPaid = (int) Payment::query()->where('club_id', $clubId)->where('status', 'successful')->whereIn('athlete_id', $this->athleteScope($clubId, $teamIds)->select('athletes.id'))->sum('amount');
        return ['charged' => $charged, 'collected' => $collected, 'outstanding' => max(0, $allCharged - $allPaid), 'rate' => $charged ? (int) round(($collected / $charged) * 100) : 0];
    }

    private function performanceSummary(int $clubId, array $teamIds, Carbon $from, Carbon $to): array
    {
        $query = PerformanceAssessment::query()->where('club_id', $clubId)->whereHas('athlete.teams', fn (Builder $team) => $team->whereIn('teams.id', $teamIds))->whereBetween('assessment_date', [$from, $to]);
        return ['count' => (clone $query)->count(), 'athletes' => (clone $query)->distinct()->count('athlete_id'), 'avg_jump' => round((float) (clone $query)->avg('vertical_jump_cm'), 1), 'avg_spike' => round((float) (clone $query)->avg('spike_reach_cm'), 1)];
    }

    private function invoiceQuery(int $clubId, array $teamIds): Builder
    {
        return Invoice::query()->where('club_id', $clubId)->whereHas('athlete.teams', fn (Builder $query) => $query->whereIn('teams.id', $teamIds));
    }

    private function athleteScope(int $clubId, array $teamIds): Builder
    {
        return \App\Models\Athlete::query()->where('club_id', $clubId)->where('is_active', true)->whereHas('teams', fn (Builder $query) => $query->whereIn('teams.id', $teamIds));
    }

    private function availableTeams(Request $request): Collection
    {
        $user = $request->user();
        return Team::query()->where('club_id', $user->club_id)->where('is_active', true)
            ->when($user->hasRole(UserRole::Coach), fn (Builder $query) => $query->whereHas('coaches', fn (Builder $coach) => $coach->whereKey($user->id)))
            ->withCount('athletes')->orderBy('name')->get();
    }

    private function selectedTeamIds(Request $request, Collection $teams): array
    {
        $allowed = $teams->pluck('id')->map(fn ($id) => (int) $id);
        if ($request->integer('team')) {
            abort_unless($allowed->contains($request->integer('team')), 403);
            return [$request->integer('team')];
        }
        return $allowed->all();
    }

    private function dateRange(Request $request): array
    {
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        return [Carbon::parse($data['from'] ?? today()->startOfMonth()->toDateString()), Carbon::parse($data['to'] ?? today()->toDateString())];
    }
}
