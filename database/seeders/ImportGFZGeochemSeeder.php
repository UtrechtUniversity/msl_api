<?php

namespace Database\Seeders;

use App\Mappers\DataPublicationImport\Additional\GfzFileMapper;
use App\Models\DataRepository;
use App\Models\Importer;
use Illuminate\Database\Seeder;

class ImportGFZGeochemSeeder extends Seeder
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
                'name' => 'GFZ Geochemistry importer',
            ],
            [
                'name' => 'GFZ Geochemistry importer',
                'description' => 'import GFZ Potsdam geochemistry data that do not include the msl tag using datacite',
                'type' => 'datacite',
                'options' => [
                    'importProcessor' => [
                        'type' => 'dataciteQuery',
                        'options' => [
                            'query' => 'types.resourceTypeGeneral:"Dataset" AND subjects.subject:"geochemistry" AND NOT subjects.subject:	"multi-scale laboratories"',
                            'prefix' => '10.5880',
                            'pageSize' => 1000,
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
