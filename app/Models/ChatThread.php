<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['club_id', 'athlete_id', 'participant_type', 'guardian_id', 'channel', 'coach_id'])]
class ChatThread extends Model
{
    public function club(): BelongsTo { return $this->belongsTo(Club::class); }
    public function athlete(): BelongsTo { return $this->belongsTo(Athlete::class); }
    public function guardian(): BelongsTo { return $this->belongsTo(User::class, 'guardian_id'); }
    public function coach(): BelongsTo { return $this->belongsTo(User::class, 'coach_id'); }
    public function messages(): HasMany { return $this->hasMany(ChatMessage::class); }
    public function latestMessage(): HasOne { return $this->hasOne(ChatMessage::class)->latestOfMany(); }
}
