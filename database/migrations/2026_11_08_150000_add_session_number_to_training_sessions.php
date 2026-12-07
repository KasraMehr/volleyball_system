<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->unsignedInteger('session_number')->nullable()->after('coach_id');
        });

        $numbers = [];
        DB::table('training_sessions')->orderBy('team_id')->orderBy('session_date')->orderBy('starts_at')->orderBy('id')
            ->get(['id', 'team_id'])->each(function (object $session) use (&$numbers): void {
                $number = ($numbers[$session->team_id] ?? 0) + 1;
                $numbers[$session->team_id] = $number;
                DB::table('training_sessions')->where('id', $session->id)->update([
                    'session_number' => $number,
                    'title' => 'جلسه '.$number,
                ]);
            });

        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->unique(['team_id', 'session_number'], 'sessions_team_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->dropUnique('sessions_team_number_unique');
            $table->dropColumn('session_number');
        });
    }
};
