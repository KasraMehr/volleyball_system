<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Athlete;
use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $threads = ChatThread::query()->where('club_id', $user->club_id)
            ->when($user->hasRole(UserRole::Guardian), fn (Builder $query) => $query->where('guardian_id', $user->id))
            ->when($user->hasRole(UserRole::Coach), fn (Builder $query) => $query->where('coach_id', $user->id)
                ->where(fn (Builder $visible) => $visible
                    ->where(fn (Builder $direct) => $direct->where('participant_type', 'coach')->where('channel', 'management'))
                    ->orWhere(fn (Builder $team) => $team->where('channel', 'coach')->whereHas('athlete.teams.coaches', fn (Builder $coach) => $coach->whereKey($user->id)))))
            ->when($user->hasRole(UserRole::ClubAdmin), fn (Builder $query) => $query->where('channel', 'management'))
            ->when($user->hasRole(UserRole::Athlete), fn (Builder $query) => $query->where('participant_type', 'athlete')
                ->whereHas('athlete', fn (Builder $athlete) => $athlete->where('user_id', $user->id)))
            ->when(! $user->hasRole(UserRole::Guardian, UserRole::Coach, UserRole::ClubAdmin, UserRole::Athlete), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->with(['athlete:id,first_name,last_name,membership_number', 'guardian:id,name', 'coach:id,name', 'latestMessage.sender:id,name'])
            ->orderByDesc('updated_at')->get()->map(fn (ChatThread $thread) => $this->threadData($thread));

        $athleteQuery = match ($user->role) {
            UserRole::Guardian => $user->guardianAthletes()->with(['teams.coaches:id,name', 'guardians:id,name']),
            UserRole::ClubAdmin => Athlete::query()->where('club_id', $user->club_id)->where('is_active', true)->with(['teams.coaches:id,name', 'guardians:id,name']),
            UserRole::Coach => Athlete::query()->visibleTo($user)->where('is_active', true)->with(['teams.coaches:id,name', 'guardians:id,name']),
            UserRole::Athlete => Athlete::query()->where('user_id', $user->id)->with(['teams.coaches:id,name', 'guardians:id,name']),
            default => null,
        };
        $athletes = $athleteQuery?->get()->map(fn (Athlete $athlete) => [
            'id' => $athlete->id, 'name' => $athlete->full_name, 'has_account' => (bool) $athlete->user_id,
            'coaches' => $athlete->teams->flatMap->coaches->unique('id')->values()->map(fn ($coach) => ['id' => $coach->id, 'name' => $coach->name]),
            'guardians' => $athlete->guardians->map(fn ($guardian) => ['id' => $guardian->id, 'name' => $guardian->name]),
        ])->values() ?? collect();

        return Inertia::render('Messages/Index', [
            'threads' => $threads,
            'athletes' => $athletes,
            'coaches' => User::query()->where('club_id', $user->club_id)->where('role', UserRole::Coach)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'guardians' => $athletes->flatMap(fn ($athlete) => $athlete['guardians']->map(fn ($guardian) => [...$guardian, 'athlete_id' => $athlete['id'], 'athlete_name' => $athlete['name']]))->values(),
            'role' => $user->role->value,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole(UserRole::Guardian, UserRole::ClubAdmin, UserRole::Coach, UserRole::Athlete), 403);
        $data = $request->validate([
            'athlete_id' => ['nullable', 'integer'],
            'channel' => ['required', Rule::in(['coach', 'management'])],
            'coach_id' => ['nullable', 'integer'],
            'participant_type' => ['nullable', Rule::in(['guardian', 'athlete', 'coach'])],
            'guardian_id' => ['nullable', 'integer'],
            'body' => ['required', 'string', 'max:3000'],
        ]);
        $athlete = null;
        $participantType = $data['participant_type'] ?? 'guardian';
        $guardianId = null;
        $coachId = null;
        $channel = $data['channel'];

        if ($user->hasRole(UserRole::Guardian)) {
            $participantType = 'guardian';
            $guardianId = $user->id;
            $athlete = $user->guardianAthletes()->whereKey($data['athlete_id'])->with('teams.coaches:id')->firstOrFail();
            if ($channel === 'coach') {
                $coachId = (int) ($data['coach_id'] ?? 0);
                abort_unless($athlete->teams->flatMap->coaches->contains('id', $coachId), 422, 'این مربی به تیم کودک متصل نیست.');
            }
        } elseif ($user->hasRole(UserRole::ClubAdmin)) {
            $channel = 'management';
            if ($participantType === 'coach') {
                $coachId = (int) ($data['coach_id'] ?? 0);
                abort_unless(User::query()->where('club_id', $user->club_id)->where('role', UserRole::Coach)->whereKey($coachId)->exists(), 422);
            } else {
                $athlete = Athlete::query()->where('club_id', $user->club_id)->whereKey($data['athlete_id'])->with('guardians:id')->firstOrFail();
                if ($participantType === 'guardian') {
                    $guardianId = (int) ($data['guardian_id'] ?? 0);
                    abort_unless($athlete->guardians->contains('id', $guardianId), 422, 'این ولی به بازیکن متصل نیست.');
                } else {
                    abort_unless($athlete->user_id, 422, 'برای این بازیکن هنوز حساب کاربری ساخته نشده است.');
                }
            }
        } elseif ($user->hasRole(UserRole::Coach)) {
            $participantType = 'athlete';
            $channel = 'coach';
            $coachId = $user->id;
            $athlete = Athlete::query()->visibleTo($user)->whereKey($data['athlete_id'])->firstOrFail();
            abort_unless($athlete->user_id, 422, 'برای این بازیکن هنوز حساب کاربری ساخته نشده است.');
        } else {
            $participantType = 'athlete';
            $athlete = Athlete::query()->where('club_id', $user->club_id)->where('user_id', $user->id)->with('teams.coaches:id')->firstOrFail();
            if ($channel === 'coach') {
                $coachId = (int) ($data['coach_id'] ?? 0);
                abort_unless($athlete->teams->flatMap->coaches->contains('id', $coachId), 422, 'این مربی به تیم شما متصل نیست.');
            }
        }

        $thread = ChatThread::query()->firstOrCreate([
            'club_id' => $user->club_id,
            'athlete_id' => $athlete?->id,
            'participant_type' => $participantType,
            'guardian_id' => $guardianId,
            'channel' => $channel,
            'coach_id' => $coachId,
        ]);
        $thread->messages()->create(['sender_id' => $user->id, 'body' => $data['body']]);
        $thread->touch();

        return redirect()->route('messages.show', $thread)->with('success', 'پیام ارسال شد.');
    }

    public function show(Request $request, ChatThread $thread): Response
    {
        $this->authorizeThread($request, $thread);
        $thread->messages()->where('sender_id', '!=', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        $thread->load(['athlete:id,first_name,last_name,membership_number', 'guardian:id,name', 'coach:id,name', 'messages.sender:id,name']);

        return Inertia::render('Messages/Show', [
            'thread' => [
                ...$this->threadData($thread),
                'messages' => $thread->messages->sortBy('created_at')->values()->map(fn ($message) => [
                    'id' => $message->id, 'body' => $message->body, 'sender_id' => $message->sender_id,
                    'sender' => $message->sender->name, 'sent_at' => $message->created_at->format('Y-m-d H:i'),
                    'mine' => $message->sender_id === $request->user()->id,
                ]),
            ],
            'role' => $request->user()->role->value,
        ]);
    }

    public function send(Request $request, ChatThread $thread): RedirectResponse
    {
        $this->authorizeThread($request, $thread);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $thread->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);
        $thread->touch();

        return back()->with('success', 'پیام ارسال شد.');
    }

    private function authorizeThread(Request $request, ChatThread $thread): void
    {
        $user = $request->user();
        $allowed = $thread->club_id === $user->club_id && match ($user->role) {
            UserRole::Guardian => $thread->guardian_id === $user->id,
            UserRole::Athlete => $thread->participant_type === 'athlete'
                && $thread->athlete()->where('user_id', $user->id)->exists(),
            UserRole::Coach => $thread->coach_id === $user->id && (
                ($thread->participant_type === 'coach' && $thread->channel === 'management')
                || ($thread->channel === 'coach' && $thread->athlete()->whereHas('teams.coaches', fn (Builder $query) => $query->whereKey($user->id))->exists())
            ),
            UserRole::ClubAdmin => $thread->channel === 'management',
            default => false,
        };
        abort_unless($allowed, 404);
    }

    private function threadData(ChatThread $thread): array
    {
        return [
            'id' => $thread->id, 'channel' => $thread->channel, 'participant_type' => $thread->participant_type,
            'channel_label' => match (true) {
                $thread->participant_type === 'coach' => 'مدیریت ↔ مربی',
                $thread->channel === 'coach' && $thread->participant_type === 'athlete' => 'بازیکن ↔ مربی',
                $thread->channel === 'coach' => 'اولیا ↔ مربی',
                $thread->participant_type === 'athlete' => 'بازیکن ↔ مدیریت',
                default => 'اولیا ↔ مدیریت',
            },
            'athlete' => $thread->athlete ? ['id' => $thread->athlete->id, 'name' => $thread->athlete->full_name, 'membership_number' => $thread->athlete->membership_number] : null,
            'guardian' => $thread->guardian?->name, 'coach' => $thread->coach?->name,
            'recipient' => match ($thread->participant_type) { 'athlete' => $thread->athlete?->full_name, 'coach' => $thread->coach?->name, default => $thread->guardian?->name },
            'latest_message' => $thread->latestMessage ? ['body' => $thread->latestMessage->body, 'sender' => $thread->latestMessage->sender->name, 'sent_at' => $thread->latestMessage->created_at->format('Y-m-d H:i')] : null,
        ];
    }
}
