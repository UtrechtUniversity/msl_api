<?php

namespace Models\DataPublication;

use App\Enums\DataCite\ContributorType;
use App\Enums\DataCite\NameType;
use App\Models\DataPublication\Contributor;
use App\Models\DataPublication\DataPublication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContributorTest extends TestCase
{
    use RefreshDatabase;

    public function test_type_casting()
    {
        $contributor = Contributor::factory()->create([
            'type' => 'DataManager',
        ]);

        $this->assertEquals(ContributorType::DataManager, $contributor->type);
    }

    public function test_name_type_casting()
    {
        $creator = Contributor::factory()
            ->for(DataPublication::factory())
            ->create([
                'name_type' => 'Personal',
            ]);

        $this->assertinstanceOf(NameType::class, $creator->name_type);
    }

    public function test_data_publication_relation()
    {
        $contributor = Contributor::factory()
            ->for(DataPublication::factory())
            ->create();

        $this->assertInstanceOf(DataPublication::class, $contributor->dataPublication);
    }

    public function test_name_identifiers_relation()
    {
        $contributor = Contributor::factory()
            ->for(DataPublication::factory())
            ->hasNameIdentifiers(4)
            ->create();

        $this->assertCount(4, $contributor->nameIdentifiers);
    }

    public function test_affiliations_relation()
    {
        $contributor = Contributor::factory()
            ->for(DataPublication::factory())
            ->hasAffiliations(3)
            ->create();

        $this->assertCount(3, $contributor->affiliations);
    }
}
