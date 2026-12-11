<?php

namespace Models\DataPublication;

use App\Enums\DataCite\RelatedIdentifierType;
use App\Enums\DataCite\RelationType;
use App\Enums\DataCite\ResourceTypeGeneral;
use App\Models\DataPublication\DataPublication;
use App\Models\DataPublication\RelatedIdentifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatedIdentifierTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_type_general_cast()
    {
        $relatedIdentifier = RelatedIdentifier::factory()
            ->for(DataPublication::factory())
            ->create(['resource_type_general' => 'Dataset',]);

        $this->assertInstanceOf(ResourceTypeGeneral::class, $relatedIdentifier->resource_type_general);
    }

    public function test_type_cast()
    {
        $relatedIdentifier = RelatedIdentifier::factory()
            ->for(DataPublication::factory())
            ->create(['type' => 'DOI',]);

        $this->assertInstanceOf(RelatedIdentifierType::class, $relatedIdentifier->type);
    }

    public function test_relation_type_cast()
    {
        $relatedIdentifier = RelatedIdentifier::factory()
            ->for(DataPublication::factory())
            ->create(['relation_type' => 'IsCitedBy',]);

        $this->assertInstanceOf(RelationType::class, $relatedIdentifier->relation_type);
    }
    public function test_data_publication_relation()
    {
        $relatedIdentifier = RelatedIdentifier::factory()
            ->for(DataPublication::factory())
            ->create();

        $this->assertInstanceOf(DataPublication::class, $relatedIdentifier->dataPublication);
    }
}
