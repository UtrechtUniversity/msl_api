<?php

namespace App\Mappers\DataPublicationImport;

use App\Exceptions\MappingException;
use App\Mappers\DataPublicationImport\Datacite\DataciteMapper;
use App\Mappers\DataPublicationImport\Helpers\KeywordHelper;
use App\Models\DataPublication\DataPublication;
use App\Models\Importer;
use App\Models\SourceDataset;
use Exception;
use Illuminate\Support\Facades\Validator;

class MappingService
{
    public function map(SourceDataset $sourceDataset, Importer $importer): DataPublication
    {
        $dataPublication = new DataPublication();

        $config = $importer->options;

        switch ($config['sourceDatasetProcessor']['type']) {
            case 'datacite':
                // extract metadata
                $metadata = json_decode($sourceDataset->source_dataset, true);

                // check if the doi already exists in the database and delete if so
                $existingDataPublication = DataPublication::where('doi', $metadata['data']['id'])->first();

                if ($existingDataPublication) {
                    $existingDataPublication->delete();
                }

                $mapper = new DataciteMapper;
                $dataPublication = $mapper->map($metadata, $dataPublication);
                break;
        }

        // set general fields independent of mapping implementation

        // set owner organization for data publication
        //$dataPublication->owner_org = $importer->dataRepository->ckan_name;

        $dataPublication->dataRepository()->associate($importer->dataRepository);

        /*

        // map keywords
        $keywordHelper = new KeywordHelper;
        $dataPublication = $keywordHelper->mapTagsToKeywords($dataPublication);

        // run description and title annotations and keyword detection
        $dataPublication = $keywordHelper->mapTextToKeywordsAnnotated($dataPublication, 'title', 'msl_title_annotated', 'title');
        $dataPublication = $keywordHelper->mapTextToKeywordsAnnotated($dataPublication, 'msl_description_abstract', 'msl_description_abstract_annotated', 'description abstract');
        $dataPublication = $keywordHelper->mapTextToKeywordsAnnotated($dataPublication, 'msl_description_methods', 'msl_description_methods_annotated', 'description methods');
        $dataPublication = $keywordHelper->mapTextToKeywordsAnnotated($dataPublication, 'msl_description_series_information', 'msl_description_series_information_annotated', 'description series');
        $dataPublication = $keywordHelper->mapTextToKeywordsAnnotated($dataPublication, 'msl_description_table_of_contents', 'msl_description_table_of_contents_annotated', 'description table of contents');
        $dataPublication = $keywordHelper->mapTextToKeywordsAnnotated($dataPublication, 'msl_description_technical_info', 'msl_description_technical_info_annotated', 'description technical information');
        $dataPublication = $keywordHelper->mapTextToKeywordsAnnotated($dataPublication, 'msl_description_other', 'msl_description_other_annotated', 'description other');

        // run additional mappers based on options
        $additionalMappers = $config['sourceDatasetProcessor']['options']['additionalMappers'] ?? null;

        if ($additionalMappers !== null) {
            foreach ($additionalMappers as $additionalMapper) {
                $mapperType = $additionalMapper['type'];
                $mapperOptions = $additionalMapper['options'];

                if (! is_array($mapperOptions)) {
                    throw new Exception(`Options property for "$mapperType" should have been an array. This is a bug.`);
                }
                $mapper = new $mapperType($mapperOptions);
                $dataPublication = $mapper->map($dataPublication, $sourceDataset);
            }
        }

        // validate data publication
        $validator = Validator::make((array) $dataPublication, $dataPublication::$importingRules);

        if ($validator->fails()) {
            throw new MappingException('Datapublication could not be validated');
        }
        */

        return $dataPublication;
    }
}
