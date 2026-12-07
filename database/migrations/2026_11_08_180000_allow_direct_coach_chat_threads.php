<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_threads', function (Blueprint $table): void {
            $table->foreignId('athlete_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Direct management-to-coach threads do not have an athlete context.
    }
};
