<?php

namespace App\Models\DataPublication;

use App\Enums\DataCite\RelatedIdentifierType;
use App\Enums\DataCite\RelationType;
use App\Enums\DataCite\ResourceTypeGeneral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RelatedIdentifier extends Model
{
    use HasFactory;

    protected $fillable = [
        'identifier',
        'type',
        'relation_type',
        'metadata_scheme',
        'metadata_scheme_uri',
        'metadata_scheme_type',
        'resource_type_general',
    ];

    protected function casts(): array
    {
        return [
            'resource_type_general' => ResourceTypeGeneral::class,
            'type' => RelatedIdentifierType::class,
            'relation_type' => RelationType::class,
        ];
    }

    public function dataPublication(): BelongsTo
    {
        return $this->belongsTo(DataPublication::class);
    }
}
