<?php

namespace Models\DataPublication;

use App\Enums\DataCite\FunderIdentifierType;
use App\Models\DataPublication\DataPublication;
use App\Models\DataPublication\FundingReference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundingReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_identifier_type_cast()
    {
        $fundingReference = FundingReference::factory()
            ->for(DataPublication::factory())
            ->create([
                'funder_identifier_type' => 'ISNI',
            ]);

        $this->assertInstanceOf(FunderIdentifierType::class, $fundingReference->funder_identifier_type);
    }
    public function test_data_publication_relation()
    {
        $fundingReference = FundingReference::factory()
            ->for(DataPublication::factory())
            ->create();

        $this->assertInstanceOf(DataPublication::class, $fundingReference->dataPublication);
    }
}
