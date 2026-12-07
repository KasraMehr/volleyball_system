<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['chat_thread_id', 'sender_id', 'body', 'read_at'])]
class ChatMessage extends Model
{
    protected function casts(): array { return ['read_at' => 'datetime']; }
    public function thread(): BelongsTo { return $this->belongsTo(ChatThread::class, 'chat_thread_id'); }
    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_id'); }
}
