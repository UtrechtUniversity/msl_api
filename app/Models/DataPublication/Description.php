<?php

namespace App\Models\DataPublication;

use App\Enums\DataCite\DescriptionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Description extends Model
{
    use HasFactory;

    protected $fillable = [
        'description',
        'annotated',
        'language',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'type' => DescriptionType::class,
        ];
    }

    public function dataPublication(): BelongsTo
    {
        return $this->belongsTo(DataPublication::class);
    }
}
