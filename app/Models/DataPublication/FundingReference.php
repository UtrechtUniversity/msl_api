<?php

namespace App\Models\DataPublication;

use App\Enums\DataCite\FunderIdentifierType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundingReference extends Model
{
    use HasFactory;

    protected $fillable = [
        'funder_name',
        'funder_identifier',
        'funder_identifier_type',
        'scheme_uri',
        'award_number',
        'award_uri',
        'award_title',
    ];

    protected function casts(): array
    {
        return [
            'funder_identifier_type' => FunderIdentifierType::class,
        ];
    }
    public function dataPublication(): BelongsTo
    {
        return $this->belongsTo(DataPublication::class);
    }
}
