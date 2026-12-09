<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kind', 'name', 'path', 'mime_type', 'size'])]
class AthleteDocument extends Model
{
    public const KINDS = [
        'portrait' => 'عکس پرسنلی',
        'sports_insurance' => 'بیمه ورزشی',
        'identity' => 'شناسنامه یا کارت ملی',
    ];

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function presentation(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'label' => self::KINDS[$this->kind],
            'name' => $this->name,
            'size' => $this->size,
            'url' => route('athlete-documents.download', $this),
        ];
    }
}
