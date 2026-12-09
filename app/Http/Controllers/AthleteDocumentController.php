<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AthleteDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AthleteDocumentController extends Controller
{
    public function download(Request $request, AthleteDocument $document): StreamedResponse
    {
        $athlete = $document->athlete;
        $user = $request->user();
        $allowed = $user
            ? $user->is_active && ($athlete->user_id === $user->id || ($user->hasRole(UserRole::ClubAdmin) && $athlete->club_id === $user->club_id))
            : ! $athlete->is_active && $athlete->registrationIncomplete() && (int) $request->session()->get('athlete_registration_id') === $athlete->id;
        abort_unless($allowed, 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
