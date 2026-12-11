<?php

namespace Models\DataPublication;

use App\Enums\DataCite\ResourceTypeGeneral;
use App\GeoJson\Feature\FeatureCollection;
use App\Models\DataPublication\AlternateIdentifier;
use App\Models\DataPublication\Contributor;
use App\Models\DataPublication\Creator;
use App\Models\DataPublication\DataPublication;
use App\Models\DataPublication\Date;
use App\Models\DataPublication\Description;
use App\Models\DataPublication\EnrichedKeyword;
use App\Models\DataPublication\File;
use App\Models\DataPublication\Format;
use App\Models\DataPublication\FundingReference;
use App\Models\DataPublication\Location;
use App\Models\DataPublication\RelatedIdentifier;
use App\Models\DataPublication\Right;
use App\Models\DataPublication\Size;
use App\Models\DataPublication\Subject;
use App\Models\DataRepository;
use App\Models\Keyword;
use App\Models\SubDomain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataPublicationTest extends TestCase
{
    use refreshDatabase;

    public function test_feature_collection_cast()
    {
        $dataPublication = DataPublication::factory()->create(
            [
                'feature_collection' => new FeatureCollection()
            ]
        );

        $this->assertInstanceOf(FeatureCollection::class, $dataPublication->feature_collection);
    }

    public function test_resource_type_general_cast()
    {
        $dataPublication = DataPublication::factory()->create(
            [
                'resource_type_general' => 'Award'
            ]
        );

        $this->assertInstanceOf(ResourceTypeGeneral::class, $dataPublication->resource_type_general);
    }

    public function test_data_repository_relation()
    {
        $dataPublication = DataPublication::factory()->create();

        $this->assertInstanceOf(DataRepository::class, $dataPublication->dataRepository);
    }

    public function test_description_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Description::factory()->count(5))
            ->create();

        $this->assertCount(5, $dataPublication->descriptions);
    }

    public function test_rights_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Right::factory()->count(2))
            ->create();

        $this->assertCount(2, $dataPublication->rights);
    }

    public function test_alternate_identifiers_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(AlternateIdentifier::factory()->count(3))
            ->create();

        $this->assertCount(3, $dataPublication->alternateIdentifiers);
    }

    public function test_related_identifiers_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(RelatedIdentifier::factory()->count(4))
            ->create();

        $this->assertCount(4, $dataPublication->relatedIdentifiers);
    }

    public function test_funding_references_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(FundingReference::factory()->count(6))
            ->create();

        $this->assertCount(6,$dataPublication->fundingReferences);
    }

    public function test_dates_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Date::factory()->count(2))
            ->create();

        $this->assertCount(2, $dataPublication->dates);
    }

    public function test_creators_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Creator::factory()->count(3))
            ->create();

        $this->assertCount(3, $dataPublication->creators);
    }

    public function test_contributors_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Contributor::factory()->count(4))
            ->create();

        $this->assertCount(4, $dataPublication->contributors);
    }

    public function test_sizes_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Size::factory()->count(8))
            ->create();

        $this->assertCount(8, $dataPublication->sizes);
    }

    public function test_formats_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Format::factory()->count(2))
            ->create();

        $this->assertCount(2, $dataPublication->formats);
    }

    public function test_original_sub_domains_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(SubDomain::factory()->count(3), 'originalSubDomains')
            ->create();

        $this->assertCount(3, $dataPublication->originalSubDomains);
    }

    public function test_interpreted_sub_domains_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(SubDomain::factory()->count(10), 'interpretedSubDomains')
            ->create();

        $this->assertCount(10, $dataPublication->interpretedSubDomains);
    }

    public function test_subjects_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Subject::factory()->count(5))
            ->create();

        $this->assertCount(5, $dataPublication->subjects);
    }

    public function test_original_keywords_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Keyword::factory()->count(12), 'originalKeywords')
            ->create();

        $this->assertCount(12, $dataPublication->originalKeywords);
    }

    public function test_enriched_keywords_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(EnrichedKeyword::factory()->count(7))
            ->create();

        $this->assertCount(7, $dataPublication->enrichedKeywords);
    }

    public function test_files_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(File::factory()->count(14))
            ->create();

        $this->assertCount(14, $dataPublication->files);
    }

    public function test_locations_relation()
    {
        $dataPublication = DataPublication::factory()
            ->has(Location::factory()->count(2))
            ->create();

        $this->assertCount(2, $dataPublication->locations);
    }
}
