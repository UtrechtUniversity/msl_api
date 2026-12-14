<?php

namespace Database\Seeders;

use App\Mappers\DataPublicationImport\Additional\GfzFileMapper;
use App\Models\DataRepository;
use App\Models\Importer;
use Illuminate\Database\Seeder;

class ImportGFZExtraSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $gfz = DataRepository::updateOrCreate(
            [
                'name' => 'GFZ Potsdam',
            ],
            [
                'name' => 'GFZ Potsdam',
                'ckan_name' => 'gfz-potsdam',
            ]
        );



        Importer::updateOrCreate(
            [
                'name' => 'GFZ Extra importer',
            ],
            [
                'name' => 'GFZ Extra importer',
                'description' => 'import GFZ Potsdam data using datacite',
                'type' => 'datacite',
                'options' => [
                    // 'importProcessor' => [
                    //     'type' => 'oaiListing',
                    //     'options' => [
                    //         'oaiEndpoint' => 'https://dataservices.gfz.de/oai-pmh',
                    //         'metadataPrefix' => 'oai_datacite',
                    //         'setDefinition' => 'epos-msl',
                    //     ],
                    // ],
                    // 'identifierProcessor' => [
                    //     'type' => 'oaiToDataciteRetrieval',
                    //     'options' => [
                    //         'oaiEndpoint' => 'https://dataservices.gfz.de/oai-pmh',
                    //         'metadataPrefix' => 'oai_datacite',
                    //     ],
                    // ],
                    'importProcessor' => [
                        'type' => 'dataciteQuery',
                        'options' => [
                            'query' => 'NOT (relatedIdentifiers.relationType:IsPreviousVersionOf) AND types.resourceTypeGeneral:"Dataset" AND subjects.subject:"geochemistry"',
                            'prefix' => '10.5880',
                            'pageSize' => 1,
                        ],
                    ],
                    'identifierProcessor' => [
                        'type' => 'dataciteJsonRetrieval',
                        'options' => [],
                    ],
                    'sourceDatasetProcessor' => [
                        'type' => 'datacite',
                        'options' => [
                            'additionalMappers' => [
                                [
                                    'type' => GfzFileMapper::class,
                                    'options' => [],
                                ],

                            ],
                        ],
                    ],
                ],
                'data_repository_id' => $gfz->id,
            ]
        );
    }
}
