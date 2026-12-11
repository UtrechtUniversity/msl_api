<?php

namespace Feature\Mappers\DataPublicationImport\Datacite;

use App\Enums\DataCite\ContributorType;
use App\Enums\DataCite\DateType;
use App\Enums\DataCite\DescriptionType;
use App\Enums\DataCite\FunderIdentifierType;
use App\Enums\DataCite\NameType;
use App\Enums\DataCite\RelatedIdentifierType;
use App\Enums\DataCite\RelationType;
use App\Enums\DataCite\ResourceTypeGeneral;
use App\Faker\DataCite4Faker;
use App\GeoJson\Feature\FeatureCollection;
use App\GeoJson\Geometry\Point;
use App\GeoJson\Geometry\Polygon;
use App\Mappers\DataPublicationImport\Datacite\Datacite4Mapper;
use App\Models\DataPublication\DataPublication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class Datacite4MapperTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_identifier()
    {
        $dataciteMetadata = new DataCite4Faker()->toArray();
        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapIdentifier($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataciteMetadata['data']['attributes']['doi'], $dataPublication->doi);
    }

    public function test_map_titles_single_title()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'titles', [
                [
                    'title' => 'Test Title'
                ]
            ]
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapTitles($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->title, 'Test Title');
    }

    public function test_map_titles_multiple_titles()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'titles', [
                [
                    'title' => 'Test Title 1',
                    'titleType' => 'TranslatedTitle'
                ],
                [
                    'title' => 'Test Title 2',
                ]
            ]
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapTitles($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->title, 'Test Title 2');
    }

    public function test_map_descriptions_no_duplicate_types()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'descriptions', [
                [
                    'description' => 'Test Description 1',
                    'descriptionType' => 'Abstract',
                    'lang' => 'en'
                ],
                [
                    'description' => 'Test Description 2',
                    'descriptionType' => 'Methods',
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapDescriptions($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->descriptions[0]->description, 'Test Description 1');
        $this->assertEquals($dataPublication->descriptions[0]->type, DescriptionType::Abstract);
        $this->assertEquals($dataPublication->descriptions[1]->description, 'Test Description 2');
        $this->assertEquals($dataPublication->descriptions[1]->type, DescriptionType::Methods);
    }

    public function test_map_descriptions_duplicate_types()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'descriptions', [
                [
                    'description' => 'Test Description 1',
                    'descriptionType' => 'Abstract',
                    'lang' => 'nl'
                ],
                [
                    'description' => 'Test Description 2',
                    'descriptionType' => 'Abstract',
                    'lang' => 'en'
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapDescriptions($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->descriptions[0]->description, 'Test Description 2');
        $this->assertEquals($dataPublication->descriptions[0]->type, DescriptionType::Abstract);
        $this->assertCount(1, $dataPublication->descriptions);
    }

    public function test_map_rights()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'rightsList', [
                [
                    'rights' => 'CreativeCommonsAttribution',
                ],
                [
                    'rights' => 'Apache License, Version 2.0',
                    'rightsUri' => 'https://creativecommons.org/licenses/by/3.0/de/',
                    'rightsIdentifier' => 'CC-BY-3.0',
                    'rightsIdentifierScheme' => 'SPDX',
                    'schemeURI' => 'https://spdx.org/licenses/',
                ],
                [
                    'rights' => 'Apache License, Version 3.0',
                    'rightsIdentifier' => 'CC-BY-4.0',
                ],
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapRights($dataciteMetadata, $dataPublication);

        $this->assertCount(3, $dataPublication->rights);
        $this->assertEquals($dataPublication->rights[0]->right, 'CreativeCommonsAttribution');

        $this->assertEquals($dataPublication->rights[1]->right, 'Apache License, Version 2.0');
        $this->assertEquals($dataPublication->rights[1]->uri, 'https://creativecommons.org/licenses/by/3.0/de/');
        $this->assertEquals($dataPublication->rights[1]->identifier, 'CC-BY-3.0');
        $this->assertEquals($dataPublication->rights[1]->identifier_scheme, 'SPDX');
        $this->assertEquals($dataPublication->rights[1]->identifier_scheme_uri, 'https://spdx.org/licenses/');

        $this->assertEquals($dataPublication->rights[2]->right, 'Apache License, Version 3.0');
        $this->assertEquals($dataPublication->rights[2]->identifier, 'CC-BY-4.0');
    }

    public function test_publication_year_mapping()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'publicationYear', '2023'
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapPublicationYear($dataciteMetadata, $dataPublication);

        $this->assertEquals(2023, $dataPublication->publication_year);
    }

    public function test_map_alternate_identifiers()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'alternateIdentifiers', [
                [
                    'alternateIdentifierType' => 'Local accession number',
                    'alternateIdentifier' => 'E-GEOD-3481',
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapAlternateIdentifiers($dataciteMetadata, $dataPublication);

        $this->assertCount(1, $dataPublication->alternateIdentifiers);
        $this->assertEquals($dataPublication->alternateIdentifiers[0]->identifier, 'E-GEOD-3481');
        $this->assertEquals($dataPublication->alternateIdentifiers[0]->type, 'Local accession number');
    }

    public function test_map_related_identifiers()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'relatedIdentifiers', [
                [
                    'relatedIdentifier' => '10.21384/bar',
                    'relatedIdentifierType' => 'DOI',
                    'relationType' => 'IsCitedBy',
                    'resourceTypeGeneral' => 'JournalArticle',
                ],
                [
                    'schemeUri' => 'http://www.ddialliance.org/Specification/DDI-Lifecycle/3.1/XMLSchema/instance.xsd',
                    'schemeType' => 'XSD',
                    'relationType' => 'HasMetadata',
                    'relatedIdentifier' => 'https://example.com/',
                    'relatedIdentifierType' => 'URL',
                    'relatedMetadataScheme' => 'DDI-L',
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapRelatedIdentifiers($dataciteMetadata, $dataPublication);

        $this->assertCount(2, $dataPublication->relatedIdentifiers);

        $this->assertEquals($dataPublication->relatedIdentifiers[0]->identifier, '10.21384/bar');
        $this->assertEquals($dataPublication->relatedIdentifiers[0]->type, RelatedIdentifierType::DOI);
        $this->assertEquals($dataPublication->relatedIdentifiers[0]->relation_type, RelationType::IsCitedBy);
        $this->assertEquals($dataPublication->relatedIdentifiers[0]->resource_type_general, ResourceTypeGeneral::JournalArticle);

        $this->assertEquals($dataPublication->relatedIdentifiers[1]->metadata_scheme_uri, 'http://www.ddialliance.org/Specification/DDI-Lifecycle/3.1/XMLSchema/instance.xsd');
        $this->assertEquals($dataPublication->relatedIdentifiers[1]->metadata_scheme_type, 'XSD');
        $this->assertEquals($dataPublication->relatedIdentifiers[1]->relation_type, RelationType::HasMetadata);
        $this->assertEquals($dataPublication->relatedIdentifiers[1]->identifier, 'https://example.com/');
        $this->assertEquals($dataPublication->relatedIdentifiers[1]->type, RelatedIdentifierType::URL);
        $this->assertEquals($dataPublication->relatedIdentifiers[1]->metadata_scheme, 'DDI-L');
    }

    public function test_map_url()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'url', 'https://example.com/data'
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapUrl($dataciteMetadata, $dataPublication);

        $this->assertEquals('https://example.com/data', $dataPublication->source_landing_page_url);
    }

    public function test_map_funding_references()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'fundingReferences', [
                [
                    'awardUri' => 'https://cordis.europa.eu/project/rcn/100180_en.html',
                    'awardTitle' => 'MOTivational strength of ecosystem services and alternative ways to express the value of BIOdiversity',
                    'funderName' => 'European Commission',
                    'awardNumber' => '282625',
                    'funderIdentifier' => 'https://doi.org/10.13039/501100000780',
                    'funderIdentifierType' => 'Crossref Funder ID',
                    'schemeUri' => 'https://www.crossref.org/services/funder-registry/',
                ],
                [
                    'awardUri' => 'https://cordis.europa.eu/project/rcn/100603_en.html',
                    'awardTitle' => 'Institutionalizing global genetic-resource commons. Global Strategies for accessing and using essential public knowledge assets in the life sciences',
                    'funderName' => 'European Commission',
                    'awardNumber' => '284382',
                    'funderIdentifier' => 'https://doi.org/10.13039/501100000780',
                    'funderIdentifierType' => 'Crossref Funder ID'
                ]
            ]
        )->toArray();
        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapFundingReferences($dataciteMetadata, $dataPublication);

        $this->assertCount(2, $dataPublication->fundingReferences);

        $this->assertEquals($dataPublication->fundingReferences[0]->funder_name, 'European Commission');
        $this->assertEquals($dataPublication->fundingReferences[0]->funder_identifier, 'https://doi.org/10.13039/501100000780');
        $this->assertEquals($dataPublication->fundingReferences[0]->funder_identifier_type, FunderIdentifierType::CrossrefFunderID);
        $this->assertEquals($dataPublication->fundingReferences[0]->scheme_uri, 'https://www.crossref.org/services/funder-registry/');
        $this->assertEquals($dataPublication->fundingReferences[0]->award_number, '282625');
        $this->assertEquals($dataPublication->fundingReferences[0]->award_uri, 'https://cordis.europa.eu/project/rcn/100180_en.html');
        $this->assertEquals($dataPublication->fundingReferences[0]->award_title, 'MOTivational strength of ecosystem services and alternative ways to express the value of BIOdiversity');

        $this->assertEquals($dataPublication->fundingReferences[1]->funder_name, 'European Commission');
        $this->assertEquals($dataPublication->fundingReferences[1]->funder_identifier, 'https://doi.org/10.13039/501100000780');
        $this->assertEquals($dataPublication->fundingReferences[1]->funder_identifier_type, FunderIdentifierType::CrossrefFunderID);
        $this->assertEquals($dataPublication->fundingReferences[1]->award_number, '284382');
        $this->assertEquals($dataPublication->fundingReferences[1]->award_uri, 'https://cordis.europa.eu/project/rcn/100603_en.html');
        $this->assertEquals($dataPublication->fundingReferences[1]->award_title, 'Institutionalizing global genetic-resource commons. Global Strategies for accessing and using essential public knowledge assets in the life sciences');
    }

    public function test_map_language()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'language', 'en'
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapLanguage($dataciteMetadata, $dataPublication);

        $this->assertEquals('en', $dataPublication->language);
    }

    public function test_map_dates()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'dates', [
                [
                    'date' => '2022-08-01',
                    'dateType'  => 'Issued',
                ],
                [
                    'date' =>  '2020-01-01',
                    'dateType' => 'Other',
                    'dateInformation' => 'Conceptualized'
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapDates($dataciteMetadata, $dataPublication);

        $this->assertCount(2, $dataPublication->dates);

        $this->assertEquals($dataPublication->dates[0]->date, '2022-08-01');
        $this->assertEquals($dataPublication->dates[0]->type, DateType::Issued);

        $this->assertEquals($dataPublication->dates[1]->date, '2020-01-01');
        $this->assertEquals($dataPublication->dates[1]->type, DateType::Other);
        $this->assertEquals($dataPublication->dates[1]->information, 'Conceptualized');
    }

    public function test_map_publishers_simple()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'publisher', 'University of Science and Technology'
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapPublishers($dataciteMetadata, $dataPublication);

        $this->assertEquals('University of Science and Technology', $dataPublication->publisher);
    }

    public function test_map_publishers_object()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'publisher', [
                'name' => 'University of Science and Technology 2',
                'nameIdentifier' => 'https://doi.org/10.1234/5678',
                'nameIdentifierScheme' => 'DOI'
            ]
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapPublishers($dataciteMetadata, $dataPublication);

        $this->assertEquals('University of Science and Technology 2', $dataPublication->publisher);
    }

    public function test_map_creators()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'creators', [
                [
                    'name' => 'Garcia, Sofia',
                    'nameType' =>  'Personal',
                    'givenName' => 'Sofia',
                    'familyName' => 'Garcia',
                    'affiliation' => [
                        [
                            'affiliationIdentifier' => 'https://ror.org/03efmqc40',
                            'affiliationIdentifierScheme' => 'ROR',
                            'name' => 'Arizona State University',
                            'schemeUri' => 'https://ror.org/'
                        ],
                        'Utrecht University'
                    ],
                    'nameIdentifiers' => [
                        [
                            'schemeUri' => 'https://orcid.org',
                            'nameIdentifier' => 'https://orcid.org/0000-0001-5727-2427',
                            'nameIdentifierScheme' => 'ORCID'
                        ]
                    ]
                ],
                [
                    'name' => 'California Digital Library',
                    'nameType' => 'Organizational',
                    'nameIdentifiers' => [
                        [
                            'schemeUri' => 'https://ror.org',
                            'nameIdentifier' => 'https://ror.org/03yrm5c26',
                            'nameIdentifierScheme' => 'ROR'
                        ]
                    ],
                    'lang' => 'en'
                ]
            ]
        )->toArray();
        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapCreators($dataciteMetadata, $dataPublication);

        $this->assertCount(2, $dataPublication->creators);

        $this->assertEquals($dataPublication->creators[0]->name, 'Garcia, Sofia');
        $this->assertEquals($dataPublication->creators[0]->first_name, 'Sofia');
        $this->assertEquals($dataPublication->creators[0]->last_name, 'Garcia');
        $this->assertEquals($dataPublication->creators[0]->name_type, NameType::Personal);
        $this->assertCount(2, $dataPublication->creators[0]->affiliations);
        $this->assertEquals($dataPublication->creators[0]->affiliations[0]->name, 'Arizona State University');
        $this->assertEquals($dataPublication->creators[0]->affiliations[0]->identifier, 'https://ror.org/03efmqc40');
        $this->assertEquals($dataPublication->creators[0]->affiliations[0]->scheme, 'ROR');
        $this->assertEquals($dataPublication->creators[0]->affiliations[0]->uri, 'https://ror.org/');
        $this->assertEquals($dataPublication->creators[0]->affiliations[1]->name, 'Utrecht University');
        $this->assertCount(1, $dataPublication->creators[0]->nameIdentifiers);
        $this->assertEquals($dataPublication->creators[0]->nameIdentifiers[0]->identifier, 'https://orcid.org/0000-0001-5727-2427');
        $this->assertEquals($dataPublication->creators[0]->nameIdentifiers[0]->scheme, 'ORCID');
        $this->assertEquals($dataPublication->creators[0]->nameIdentifiers[0]->uri, 'https://orcid.org');

        $this->assertEquals($dataPublication->creators[1]->name, 'California Digital Library');
        $this->assertEquals($dataPublication->creators[1]->name_type, NameType::Organizational);
        $this->assertCount(0, $dataPublication->creators[1]->affiliations);
        $this->assertCount(1, $dataPublication->creators[1]->nameIdentifiers);
        $this->assertEquals($dataPublication->creators[1]->nameIdentifiers[0]->identifier, 'https://ror.org/03yrm5c26');
        $this->assertEquals($dataPublication->creators[1]->nameIdentifiers[0]->scheme, 'ROR');
        $this->assertEquals($dataPublication->creators[1]->nameIdentifiers[0]->uri, 'https://ror.org');
    }

    public function test_map_version()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'version', '1.0'
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapVersion($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->datacite_version, '1.0');
    }

    public function test_map_resource_types()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'types', [
                'resourceType' => 'Census Data',
                'resourceTypeGeneral' => 'Dataset'
            ]
        )->toArray();

        $dataPublication = new DataPublication();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapResourceTypes($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->resource_type, 'Census Data');
        $this->assertEquals($dataPublication->resource_type_general, ResourceTypeGeneral::Dataset);
    }

    public function test_map_contributors()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'contributors', [
                [
                    'name' => 'Garcia, Sofia',
                    'nameType' => 'Personal',
                    'givenName' => 'Sofia',
                    'familyName' => 'Garcia',
                    'affiliation' => [
                        [
                            'affiliationIdentifier' => 'https://ror.org/03efmqc40',
                            'affiliationIdentifierScheme' => 'ROR',
                            'name' => 'Arizona State University',
                            'schemeUri' => 'https://ror.org/'
                        ],
                        'Utrecht University'
                    ],
                    'contributorType' => 'DataCollector',
                    'nameIdentifiers' => [
                        [
                            'schemeUri' => 'https://orcid.org',
                            'nameIdentifier' => 'https://orcid.org/0000-0001-5727-2427',
                            'nameIdentifierScheme' => 'ORCID'
                        ]
                    ]
                ],
                [
                    'name' => 'California Digital Library',
                    'nameType' => 'Organizational',
                    'contributorType' => 'HostingInstitution',
                    'nameIdentifiers' => [
                        [
                            'schemeUri' => 'https://ror.org',
                            'nameIdentifier' => 'https://ror.org/03yrm5c26',
                            'nameIdentifierScheme' => 'ROR'
                        ],
                    ],
                    'lang' => 'en'
                ]
            ]
        )->toArray();
        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapContributors($dataciteMetadata, $dataPublication);

        $this->assertCount(2, $dataPublication->contributors);

        $this->assertEquals($dataPublication->contributors[0]->name, 'Garcia, Sofia');
        $this->assertEquals($dataPublication->contributors[0]->type, ContributorType::DataCollector);
        $this->assertEquals($dataPublication->contributors[0]->first_name, 'Sofia');
        $this->assertEquals($dataPublication->contributors[0]->last_name, 'Garcia');
        $this->assertEquals($dataPublication->contributors[0]->name_type, NameType::Personal);
        $this->assertCount(2, $dataPublication->contributors[0]->affiliations);
        $this->assertEquals($dataPublication->contributors[0]->affiliations[0]->name, 'Arizona State University');
        $this->assertEquals($dataPublication->contributors[0]->affiliations[0]->identifier, 'https://ror.org/03efmqc40');
        $this->assertEquals($dataPublication->contributors[0]->affiliations[0]->scheme, 'ROR');
        $this->assertEquals($dataPublication->contributors[0]->affiliations[0]->uri, 'https://ror.org/');
        $this->assertEquals($dataPublication->contributors[0]->affiliations[1]->name, 'Utrecht University');
        $this->assertCount(1, $dataPublication->contributors[0]->nameIdentifiers);
        $this->assertEquals($dataPublication->contributors[0]->nameIdentifiers[0]->identifier, 'https://orcid.org/0000-0001-5727-2427');
        $this->assertEquals($dataPublication->contributors[0]->nameIdentifiers[0]->scheme, 'ORCID');
        $this->assertEquals($dataPublication->contributors[0]->nameIdentifiers[0]->uri, 'https://orcid.org');

        $this->assertEquals($dataPublication->contributors[1]->name, 'California Digital Library');
        $this->assertEquals($dataPublication->contributors[1]->type, ContributorType::HostingInstitution);
        $this->assertEquals($dataPublication->contributors[1]->name_type, NameType::Organizational);
        $this->assertCount(0, $dataPublication->contributors[1]->affiliations);
        $this->assertCount(1, $dataPublication->contributors[1]->nameIdentifiers);
        $this->assertEquals($dataPublication->contributors[1]->nameIdentifiers[0]->identifier, 'https://ror.org/03yrm5c26');
        $this->assertEquals($dataPublication->contributors[1]->nameIdentifiers[0]->scheme, 'ROR');
        $this->assertEquals($dataPublication->contributors[1]->nameIdentifiers[0]->uri, 'https://ror.org');
    }

    public function test_map_sizes()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'sizes', [
                '15 pages',
                '1 MB'
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapSizes($dataciteMetadata, $dataPublication);

        $this->assertCount(2, $dataPublication->sizes);
        $this->assertEquals($dataPublication->sizes[0]->size, '15 pages');
        $this->assertEquals($dataPublication->sizes[1]->size, '1 MB');
    }

    public function test_map_formats()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'formats', [
                "application/xml"
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapFormats($dataciteMetadata, $dataPublication);

        $this->assertCount(1, $dataPublication->formats);
        $this->assertEquals($dataPublication->formats[0]->format, "application/xml");
    }

    public function test_map_subjects()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'subjects', [
                [
                    'subject' => 'Climate change mitigation',
                    'schemeUri' => 'https://id.loc.gov/authorities/subjects.html',
                    'valueUri' => 'https://id.loc.gov/authorities/subjects/sh2009009655.html',
                    'subjectScheme' => 'Library of Congress Subject Headings (LCSH)',
                    'lang' => 'en'
                ],
                [
                    'subject' => 'Climate change processes',
                    'schemeUri' => 'https://www.abs.gov.au/statistics/classifications/australian-and-new-zealand-standard-research-classification-anzsrc',
                    'valueUri' => 'https://id.loc.gov/authorities/subjects/sh2009009655.html',
                    'subjectScheme' => 'ANZSRC Fields of Research',
                    'classificationCode' => '370201',
                    'lang' => 'en'
                ],
                [
                    'subject' => 'Keyword 1',
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapSubjects($dataciteMetadata, $dataPublication);

        $this->assertCount(3, $dataPublication->subjects);

        $this->assertEquals($dataPublication->subjects[0]->subject, 'Climate change mitigation');
        $this->assertEquals($dataPublication->subjects[0]->scheme_uri, 'https://id.loc.gov/authorities/subjects.html');
        $this->assertEquals($dataPublication->subjects[0]->value_uri, 'https://id.loc.gov/authorities/subjects/sh2009009655.html');
        $this->assertEquals($dataPublication->subjects[0]->subject_scheme, 'Library of Congress Subject Headings (LCSH)');
        $this->assertEquals($dataPublication->subjects[0]->classification_code, '');

        $this->assertEquals($dataPublication->subjects[1]->subject, 'Climate change processes');
        $this->assertEquals($dataPublication->subjects[1]->scheme_uri, 'https://www.abs.gov.au/statistics/classifications/australian-and-new-zealand-standard-research-classification-anzsrc');
        $this->assertEquals($dataPublication->subjects[1]->value_uri, 'https://id.loc.gov/authorities/subjects/sh2009009655.html');
        $this->assertEquals($dataPublication->subjects[1]->subject_scheme, 'ANZSRC Fields of Research');
        $this->assertEquals($dataPublication->subjects[1]->classification_code, '370201');

        $this->assertEquals($dataPublication->subjects[2]->subject, 'Keyword 1');
    }

    public function test_map_geo_locations_point()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'geoLocations', [
                [
                    'geoLocationPlace' => 'New York',
                    'geoLocationPoint' => [
                        'pointLatitude' => 40.7128,
                        'pointLongitude' => -74.0060
                    ]
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapGeolocations($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->locations[0]->name, 'New York');
        $this->assertInstanceOf(FeatureCollection::class, $dataPublication->feature_collection);
        $this->assertInstanceOf(Point::class, $dataPublication->feature_collection->features[0]->geometry);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->x, '-74.0060');
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->y, '40.7128');

        $this->assertEquals($dataPublication->surface_area, 0);
    }

    public function test_map_geo_locations_box()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'geoLocations', [
                [
                    'geoLocationBox' => [
                        'eastBoundLongitude' =>  100,
                        'northBoundLatitude' => 50.28,
                        'southBoundLatitude' => 25.24,
                        'westBoundLongitude' => 125
                    ]
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapGeolocations($dataciteMetadata, $dataPublication);

        $this->assertInstanceOf(FeatureCollection::class, $dataPublication->feature_collection);
        $this->assertInstanceOf(Polygon::class, $dataPublication->feature_collection->features[0]->geometry);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[0]->x, 125.0);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[0]->y, 50.28);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[1]->x, 125.0);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[1]->y, 25.24);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[2]->x, 100.0);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[2]->y, 25.24);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[3]->x, 100.0);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[3]->y, 50.28);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[4]->x, 125.0);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[4]->y, 50.28);

        $this->assertEquals($dataPublication->surface_area, 62600);
    }

    public function test_map_geo_locations_polygon()
    {
        $dataciteMetadata = new DataCite4Faker()->setAttribute(
            'geoLocations', [
                [
                    'geoLocationPlace' => 'Triangle Park, Vancouver, British Columbia, Canada',
                    'geoLocationPolygon' => [
                        [
                            'polygonPoint' => [
                                "pointLatitude" => 49.27221864484867,
                                "pointLongitude" => -123.10816711373577
                            ]
                        ],
                        [
                            'polygonPoint' => [
                                'pointLatitude' => 49.27221277624654,
                                'pointLongitude' => -123.1079152171403
                            ]
                        ],
                        [
                            'polygonPoint' => [
                                'pointLatitude' => 49.271782397943014,
                                'pointLongitude' => -123.10793993417674
                            ]
                        ],
                        [
                            'polygonPoint' => [
                                'pointLatitude' => 49.27178389083912,
                                'pointLongitude' => -123.10797492052856
                            ]
                        ],
                        [
                            'polygonPoint' => [
                                'pointLatitude' => 49.27221864484867,
                                'pointLongitude' => -123.10816711373577
                            ]
                        ],
                        [
                            'inPolygonPoint' => [
                                'pointLatitude' => 49.272001,
                                'pointLongitude' => -123.108041
                            ]
                        ]
                    ]
                ]
            ]
        )->toArray();

        $dataPublication = DataPublication::factory()->create();
        $mapper = new Datacite4Mapper();

        $dataPublication = $mapper->mapGeolocations($dataciteMetadata, $dataPublication);

        $this->assertEquals($dataPublication->locations[0]->name, 'Triangle Park, Vancouver, British Columbia, Canada');

        $this->assertInstanceOf(FeatureCollection::class, $dataPublication->feature_collection);
        $this->assertInstanceOf(Polygon::class, $dataPublication->feature_collection->features[0]->geometry);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[0]->x, -123.10816711373577);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[0]->y, 49.27221864484867);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[1]->x, -123.1079152171403);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[1]->y, 49.27221277624654);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[2]->x, -123.10793993417674);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[2]->y, 49.271782397943014);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[3]->x, -123.10797492052856);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[3]->y, 49.27178389083912);

        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[4]->x, -123.10816711373577);
        $this->assertEquals($dataPublication->feature_collection->features[0]->geometry->points[4]->y, 49.27221864484867);

        $this->assertEquals($dataPublication->surface_area, 0);
    }
}
