<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\AthleteDocument;
use App\Models\Club;
use App\Models\Team;
use App\Models\User;
use App\Support\IranianMobile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AthleteRegistrationController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $pending = Athlete::find($request->session()->get('athlete_registration_id'));
        if ($pending?->registrationIncomplete()) {
            return redirect()->route('athlete.register.'.$pending->registration_status);
        }
        $coaches = User::query()
            ->where('role', UserRole::Coach)
            ->where('is_active', true)
            ->whereHas('club', fn (Builder $query) => $query->where('status', 'active'))
            ->whereHas('assignedTeams', fn (Builder $query) => $query->where('teams.is_active', true))
            ->with(['assignedTeams' => fn ($query) => $query->where('teams.is_active', true)->select('teams.id', 'teams.name', 'teams.gender', 'teams.club_id')])
            ->orderBy('name')
            ->get()
            ->map(fn (User $coach) => [
                'id' => $coach->id,
                'name' => $coach->name,
                'club_id' => $coach->club_id,
                'teams' => $coach->assignedTeams->where('club_id', $coach->club_id)->map(fn (Team $team) => [
                    'id' => $team->id, 'name' => $team->name, 'gender' => $team->gender,
                ])->values(),
            ]);

        $readyClubIds = $coaches->filter(fn (array $coach) => $coach['teams']->isNotEmpty())->pluck('club_id')->all();

        return Inertia::render('Auth/RegisterAthlete', [
            'clubs' => Club::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'city', 'province'])->map(fn (Club $club) => [
                'id' => $club->id,
                'name' => $club->name,
                'city' => $club->city,
                'province' => $club->province,
                'registration_ready' => in_array($club->id, $readyClubIds, true),
            ]),
            'coaches' => $coaches->filter(fn (array $coach) => $coach['teams']->isNotEmpty())->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pending = Athlete::find($request->session()->get('athlete_registration_id'));
        if ($pending?->registrationIncomplete()) {
            return redirect()->route('athlete.register.'.$pending->registration_status);
        }
        $request->merge(['phone' => IranianMobile::normalize($request->input('phone'))]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'regex:/^09[0-9]{9}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'club_id' => ['required', 'integer', Rule::exists('clubs', 'id')->where('status', 'active')],
            'coach_id' => ['required', 'integer'],
            'team_id' => ['required', 'integer'],
        ]);

        $coach = User::query()
            ->whereKey($data['coach_id'])
            ->where('role', UserRole::Coach)
            ->where('is_active', true)
            ->where('club_id', $data['club_id'])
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

        $athlete = DB::transaction(function () use ($data, $coach, $team): Athlete {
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
                'registration_status' => 'documents',
            ]);

            $athlete->teams()->attach($team->id, ['joined_at' => today()->toDateString(), 'is_active' => true]);
            return $athlete;
        });

        $request->session()->regenerate();
        $request->session()->put('athlete_registration_id', $athlete->id);

        return redirect()->route('athlete.register.documents');
    }

    public function documents(Request $request): Response
    {
        $athlete = $request->attributes->get('registrationAthlete');

        return Inertia::render('Auth/RegistrationDocuments', [
            'athleteName' => $athlete->full_name,
            'documents' => $athlete->documents->map->presentation()->values(),
        ]);
    }

    public function storeDocuments(Request $request): RedirectResponse
    {
        /** @var Athlete $athlete */
        $athlete = $request->attributes->get('registrationAthlete');
        $existing = $athlete->documents->keyBy('kind');
        $rules = [];
        foreach (AthleteDocument::KINDS as $kind => $label) {
            $rules[$kind] = [
                $existing->has($kind) ? 'nullable' : 'required',
                'file',
                $kind === 'portrait' ? 'mimes:jpg,jpeg,png,webp' : 'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ];
            if ($kind === 'portrait') $rules[$kind][] = 'image';
        }
        $request->validate($rules, [
            'required' => 'لطفاً :attribute را ارسال کنید.',
            'max' => 'حجم :attribute باید حداکثر ۵ مگابایت باشد.',
            'mimes' => 'فرمت :attribute مجاز نیست.',
            'image' => ':attribute باید یک تصویر معتبر باشد.',
            'uploaded' => 'ارسال :attribute ناموفق بود. حجم فایل را بررسی و دوباره تلاش کنید.',
        ], AthleteDocument::KINDS);

        $newPaths = [];
        $oldPaths = [];
        try {
            DB::transaction(function () use ($athlete, $request, &$newPaths, &$oldPaths): void {
                $locked = Athlete::whereKey($athlete->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->registrationIncomplete(), 409);
                foreach (AthleteDocument::KINDS as $kind => $label) {
                    if (! $request->hasFile($kind)) continue;
                    $file = $request->file($kind);
                    $path = $file->store("athlete-documents/{$athlete->id}", 'local');
                    if (! $path) throw new \RuntimeException('Unable to store registration document.');
                    $newPaths[] = $path;
                    $old = $locked->documents()->where('kind', $kind)->first();
                    if ($old) $oldPaths[] = $old->path;
                    $locked->documents()->updateOrCreate(['kind' => $kind], [
                        'name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 200),
                        'path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
                abort_unless($locked->hasRegistrationDocuments(), 422);
                $locked->update(['registration_status' => 'payment']);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }
        Storage::disk('local')->delete($oldPaths);

        return redirect()->route('athlete.register.payment');
    }

    public function payment(Request $request): Response|RedirectResponse
    {
        $athlete = $request->attributes->get('registrationAthlete');
        if ($athlete->registration_status !== 'payment' || ! $athlete->hasRegistrationDocuments()) {
            return redirect()->route('athlete.register.documents');
        }

        return Inertia::render('Auth/RegistrationPayment', [
            'athleteName' => $athlete->full_name,
            'clubName' => $athlete->club->name,
            'amount' => 0,
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $athlete = $request->attributes->get('registrationAthlete');
        $completed = DB::transaction(function () use ($athlete): bool {
            $locked = Athlete::whereKey($athlete->id)->lockForUpdate()->firstOrFail();
            if ($locked->registration_status !== 'payment' || ! $locked->hasRegistrationDocuments()) return false;
            // Free registration confirmation only; no payment or invoice is created.
            $locked->update(['registration_status' => 'completed', 'registration_submitted_at' => now(), 'is_active' => true]);
            $locked->user()->update(['is_active' => true]);
            return true;
        });
        if (! $completed) return redirect()->route('athlete.register.documents');
        $request->session()->forget('athlete_registration_id');
        Auth::login($athlete->user()->firstOrFail());
        $request->session()->regenerate();

        return redirect()->route('athlete')
            ->with('success', 'ثبت‌نام تکمیل شد و حساب شما فعال است. به باشگاه خوش آمدید!');
    }
}
