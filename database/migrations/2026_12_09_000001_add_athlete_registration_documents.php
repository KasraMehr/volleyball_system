<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('athletes', function (Blueprint $table): void {
            // Null keeps existing and manually created memberships unchanged.
            $table->string('registration_status', 20)->nullable();
            $table->timestamp('registration_submitted_at')->nullable();
        });
        Schema::create('athlete_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('athlete_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->string('name');
            $table->string('path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
            $table->unique(['athlete_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('athlete_documents');
        Schema::table('athletes', function (Blueprint $table): void {
            $table->dropColumn(['registration_status', 'registration_submitted_at']);
        });
    }
};
