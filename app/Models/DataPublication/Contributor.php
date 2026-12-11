<?php

namespace App\Models\DataPublication;

use App\Enums\DataCite\ContributorType;
use App\Enums\DataCite\NameType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Contributor extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'name',
        'first_name',
        'last_name',
        'name_type',
    ];

    protected function casts(): array
    {
        return [
            'type' => ContributorType::class,
            'name_type' => NameType::class,
        ];
    }

    public function dataPublication(): BelongsTo
    {
        return $this->belongsTo(DataPublication::class);
    }

    public function nameIdentifiers(): MorphMany
    {
        return $this->morphMany(NameIdentifier::class, 'identifiable');
    }

    public function affiliations(): MorphMany
    {
        return $this->morphMany(Affiliation::class, 'affiliatable');
    }
}
