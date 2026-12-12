<?php

namespace App\Mappers\DataPublicationImport\Datacite;

use App\Exceptions\MappingException;
use App\GeoJson\BoundingBox;
use App\GeoJson\Feature\Feature;
use App\GeoJson\Feature\FeatureCollection;
use App\GeoJson\Geometry\Collection;
use App\GeoJson\Geometry\Point;
use App\GeoJson\Geometry\Polygon;
use App\Mappers\DataPublicationImport\MapperInterface;
use App\Models\DataPublication\DataPublication;

class Datacite4Mapper implements MapperInterface
{
    public function map(array $metadata, DataPublication $dataPublication): DataPublication
    {
        // map all fields
        // start with the identifier to enable usage in logging/exceptions
        $dataPublication = $this->mapIdentifier($metadata, $dataPublication);
        $dataPublication = $this->mapTitles($metadata, $dataPublication);
        $dataPublication = $this->mapPublicationYear($metadata, $dataPublication);
        $dataPublication = $this->mapUrl($metadata, $dataPublication);
        $dataPublication = $this->mapLanguage($metadata, $dataPublication);
        $dataPublication = $this->mapPublishers($metadata, $dataPublication);
        $dataPublication = $this->mapVersion($metadata, $dataPublication);

        $dataPublication = $this->mapResourceTypes($metadata, $dataPublication);

        $dataPublication->citation = '';

        $dataPublication->save();

        $dataPublication = $this->mapDescriptions($metadata, $dataPublication);
        $dataPublication = $this->mapRights($metadata, $dataPublication);
        $dataPublication = $this->mapAlternateIdentifiers($metadata, $dataPublication);
        $dataPublication = $this->mapRelatedIdentifiers($metadata, $dataPublication);
        $dataPublication = $this->mapFundingReferences($metadata, $dataPublication);
        $dataPublication = $this->mapDates($metadata, $dataPublication);
        $dataPublication = $this->mapCreators($metadata, $dataPublication);
        $dataPublication = $this->mapResourceTypes($metadata, $dataPublication);
        $dataPublication = $this->mapContributors($metadata, $dataPublication);
        $dataPublication = $this->mapSizes($metadata, $dataPublication);
        $dataPublication = $this->mapFormats($metadata, $dataPublication);
        $dataPublication = $this->mapSubjects($metadata, $dataPublication);
        $dataPublication = $this->mapGeolocations($metadata, $dataPublication);

        return $dataPublication;
    }

    /**
     * Takes available entries from 'alternateIdentifiers'
     * and adds those to the dataset
     * this is optional
     */
    public function mapAlternateIdentifiers(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $altIds = $metadata['data']['attributes']['alternateIdentifiers'];

        if ($altIds > 0) {
            foreach ($altIds as $altIdEntry) {
                $dataPublication->alternateIdentifiers()->create([
                    'identifier' => $altIdEntry['alternateIdentifier'],
                    'type' => $altIdEntry['alternateIdentifierType'],
                ]);
            }
        }

        return $dataPublication;
    }

    /**
     * Maps the publicationYear of a datacite entry
     * It is a mandatory entry, failure throws exception
     * @throws MappingException
     */
    public function mapPublicationYear(array $metadata, DataPublication $dataPublication): DataPublication
    {
        if (isset($metadata['data']['attributes']['publicationYear'])) {
            $publicationYear = $metadata['data']['attributes']['publicationYear'];
        } else {
            throw new MappingException($dataPublication->doi.': publicationYear cannot be mapped: does not exist in entry');
        }

        if (strlen($publicationYear) > 0) {
            $dataPublication->publication_year = $publicationYear;
        } else {
            throw new MappingException($dataPublication->doi.': publicationYear string empty');
        }

        return $dataPublication;
    }

    /**
     * Maps the identifier/doi of a datacite entry
     * It is a mandatory entry, failure throws exception
     * @throws MappingException
     */
    public function mapIdentifier(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $identifier = '';

        if (isset($metadata['data']['attributes']['doi'])) {
            $identifier = $metadata['data']['attributes']['doi'];
        } else {
            throw new MappingException('Identifier/doi cannot be mapped: does not exist in entry');
        }

        if (strlen($identifier) > 0) {
            $dataPublication->doi = $identifier;
        } else {
            throw new MappingException('Identifier/doi string empty');
        }

        return $dataPublication;
    }

    /**
     * Maps the rights of a datacite entry
     * It is an optional entry
     */
    public function mapRights(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $rights = $metadata['data']['attributes']['rightsList'];

        if ($rights > 0) {
            foreach ($rights as $right) {
                $dataPublication->rights()->create([
                    'right' => $right['rights'],
                    'uri' => ($right['rightsUri'] ?? ''),
                    'identifier' => ($right['rightsIdentifier'] ?? ''),
                    'identifier_scheme' => ($right['rightsIdentifierScheme'] ?? ''),
                    'identifier_scheme_uri' => ($right['schemeURI'] ?? ''),
                ]);
            }
        }

        return $dataPublication;
    }

    /**
     * chooses one description from the datacite entry according to the following priorities
     * if multiple descriptions are available:
     *
     * 'descriptionType' not set
     * no "lang" property set
     * "lang" property set and empty
     * 'lang' set to 'en'
     * 'lang set to 'en-GB'
     * if none apply take first in list
     *
     * THis is an optional entry
     *
     * ASSUMPTIONS FOR PRIORITIES ARE COMMENTED IN THE FUNCTION
     */
    public function mapDescriptions(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $descriptions = $metadata['data']['attributes']['descriptions'];
        $descriptionsByType = [];

        foreach ($descriptions as $description) {
            $descriptionsByType[$description['descriptionType']][] = $description;
        }

        foreach ($descriptionsByType as $descriptionType => $descriptionCandidates) {
            $mainDescriptionByType = $this->getEntryFilterByLang($descriptionCandidates);

            $dataPublication->descriptions()->create([
                'type' => $descriptionType,
                'description' => $mainDescriptionByType['description'],
                'annotated' => '',
                'language' => ($mainDescriptionByType['lang'] ?? ''),
            ]);
        }

        return $dataPublication;
    }

    /**
     * chooses one title from the datacite entry according to the following priorities
     * if multiple titles are available:
     *
     * 'titleType' not set
     * no "lang" property set
     * "lang" property set and empty
     * 'lang' set to 'en'
     * 'lang set to 'en-GB'
     * if none apply take first in list
     *
     * this entry is mandatory
     *
     * ASSUMPTIONS FOR PRIORITIES ARE COMMENTED IN THE FUNCTION
     * @throws MappingException
     */
    public function mapTitles(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $titles = $metadata['data']['attributes']['titles'];
        $titleSize = count($titles);

        // there MUST be at least one title, otherwise it is an exeption
        if ($titleSize > 0) {
            $dataPublication->title_annotated = '';
            $titlesCandidates = [];

            // ///////////////  additional notes
            // -> multiple 'title' entries without 'titleType' must have unique languages
            // -> 'lang' can be empty
            // ///////////////

            if ($titleSize > 1) {
                // filter the titles for the ones which dont have 'titleType', this is the indicator for main title
                foreach ($titles as $title) {
                    if (! isset($title['titleType']) && isset($title['title'])) {
                        array_push($titlesCandidates, $title);
                    }
                }

                if(count($titlesCandidates) > 0) {
                    $dataPublication->title = $this->getEntryFilterByLang($titlesCandidates)['title'];
                } else {
                    $dataPublication->title = $this->getEntryFilterByLang($titles)['title'];
                }


                return $dataPublication;

            } else {
                // the only title present
                $dataPublication->title = $metadata['data']['attributes']['titles'][0]['title'];

                return $dataPublication;
            }

        } else {
            throw new MappingException($dataPublication->doi.': No title mapped');
        }
    }

    /**
     * This function filters an array based on its "lang" entry
     */
    private function getEntryFilterByLang(array $allCandidates): array
    {
        // check if no "lang" property is set
        // THIS ASSUMES THAT THERE CAN BE ONLY ONE ENTRY WITHOUT TITLE
        foreach ($allCandidates as $candidate) {
            if (! isset($candidate['lang'])) {
                return $candidate;
            }
        }

        // "lang" is set but empty
        // THIS ASSUMES THAT THERE CAN BE ONLY ONE ENTRY WITH AN EMPTY LANG
        foreach ($allCandidates as $candidate) {
            if ($candidate['lang'] == '') {
                return $candidate;
            }
        }

        // THIS ASSUMES THAT THERE CAN BE ONLY ONE ENTRY WITH 'en'
        foreach ($allCandidates as $candidate) {
            if ($candidate['lang'] == 'en') {
                return $candidate;
            }
        }

        // THIS ASSUMES THAT THERE CAN BE ONLY ONE ENTRY WITH 'en-GB'
        foreach ($allCandidates as $candidate) {
            if ($candidate['lang'] == 'en-GB') {
                return $candidate;
            }
        }

        // nothing left. Just take the first one
        return $allCandidates[0];
    }

    /**
     * stores the related identifiers to the dataset
     *
     * this entry is optional
     */
    public function mapRelatedIdentifiers(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $relatedIdentifiers = $metadata['data']['attributes']['relatedIdentifiers'];

        if (count($relatedIdentifiers) > 0) {
            foreach ($relatedIdentifiers as $relatedIdentifier) {
                $dataPublication->relatedIdentifiers()->create([
                    'identifier' => $relatedIdentifier['relatedIdentifier'],
                    'type' => $relatedIdentifier['relatedIdentifierType'],
                    'relation_type' => $relatedIdentifier['relationType'],
                    'metadata_scheme' => ($relatedIdentifier['relatedMetadataScheme'] ?? ''),
                    'metadata_scheme_uri' => ($relatedIdentifier['schemeUri'] ?? ''),
                    'metadata_scheme_type' => ($relatedIdentifier['schemeType'] ?? ''),
                    'resource_type_general' => ($relatedIdentifier['resourceTypeGeneral'] ?? null),
                ]);
            }
        }

        return $dataPublication;
    }

    /**
     * stores the url to the dataset
     * this is not part of the data-publication but part of the api response
     */
    public function mapUrl(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $dataPublication->source_landing_page_url = ($metadata['data']['attributes']['url'] ?? throw new MappingException($dataPublication->doi . ': No url mapped'));

        return $dataPublication;
    }

    /**
     * maps the available funding references
     * fundername is madatory
     */
    public function mapFundingReferences(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $fundingReferences = $metadata['data']['attributes']['fundingReferences'];

        if ($fundingReferences > 0) {
            foreach ($fundingReferences as $fundingReference) {
                $dataPublication->fundingReferences()->create([
                    'funder_name' => $fundingReference['funderName'],
                    'funder_identifier' => ($fundingReference['funderIdentifier'] ?? ''),
                    'funder_identifier_type' => ($fundingReference['funderIdentifierType'] ?? null),
                    'scheme_uri' => ($fundingReference['schemeUri'] ?? ''),
                    'award_number' => ($fundingReference['awardNumber'] ?? ''),
                    'award_uri' => ($fundingReference['awardUri'] ?? ''),
                    'award_title' => ($fundingReference['awardTitle'] ?? ''),
                ]);
            }
        }

        return $dataPublication;
    }

    /*
     * stores the language to the dataset
     * this entry is optional
     */
    public function mapLanguage(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $lang = '';

        if (isset($metadata['data']['attributes']['language'])) {
            $lang = $metadata['data']['attributes']['language'];
        }

        $dataPublication->language = $lang;

        return $dataPublication;
    }

    /**
     * stores the dates to the dataset
     * this entry is optional
     */
    public function mapDates(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $allDates = $metadata['data']['attributes']['dates'];

        if (count($allDates) > 0) {
            foreach ($allDates as $date) {
                $dataPublication->dates()->create([
                    'date' => $date['date'],
                    'type' => $date['dateType'],
                    'information' => $date['dateInformation'] ?? '',
                ]);
            }
        }

        return $dataPublication;
    }

    /**
     * stores the publishers to the dataset
     * this entry is mandatory
     */
    public function mapPublishers(array $metadata, DataPublication $dataPublication): DataPublication
    {
        if (isset($metadata['data']['attributes']['publisher'])) {
            $publisherEntry = $metadata['data']['attributes']['publisher'];

            if (isset($publisherEntry['name'])) {
                $dataPublication->publisher = $publisherEntry['name'];
            }

            if (! is_array($publisherEntry)) {
                $dataPublication->publisher = $publisherEntry;
            }
        } else {
            throw new MappingException($dataPublication->doi.': No publisher mapped');
        }

        return $dataPublication;
    }

    /**
     * stores the creators to the dataset
     * this entry is mandatory
     */
    public function mapCreators(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $dataciteCreators = $metadata['data']['attributes']['creators'];

        if (count($dataciteCreators) > 0) {
            foreach ($dataciteCreators as $dataciteCreator) {
                $creator = $dataPublication->creators()->create([
                    'name' => $dataciteCreator['name'] ?? '',
                    'first_name' => $dataciteCreator['givenName'] ?? '',
                    'last_name' => $dataciteCreator['familyName'] ?? '',
                    'name_type' => $dataciteCreator['nameType'] ?? '',
                ]);

                if (isset($dataciteCreator['nameIdentifiers']) && $dataciteCreator['nameIdentifiers'] > 0) {
                    foreach ($dataciteCreator['nameIdentifiers'] as $dataciteCreatorNameIdentifier) {
                        $creator->nameIdentifiers()->create([
                            'identifier' => $dataciteCreatorNameIdentifier['nameIdentifier'],
                            'scheme' => $dataciteCreatorNameIdentifier['nameIdentifierScheme'],
                            'uri' => $dataciteCreatorNameIdentifier['schemeUri'] ?? '',
                        ]);
                    }
                }

                if (isset($dataciteCreator['affiliation']) && $dataciteCreator['affiliation'] > 0) {
                    foreach ($dataciteCreator['affiliation'] as $dataciteCreatorAffiliation) {
                        if(is_array($dataciteCreatorAffiliation)) {
                            $creator->affiliations()->create([
                                'name' => $dataciteCreatorAffiliation['name'],
                                'identifier' => $dataciteCreatorAffiliation['affiliationIdentifier'] ?? '',
                                'scheme' => $dataciteCreatorAffiliation['affiliationIdentifierScheme'] ?? '',
                                'uri' => $dataciteCreatorAffiliation['schemeUri'] ?? '',
                            ]);
                        } else {
                            $creator->affiliations()->create([
                                'name' => $dataciteCreatorAffiliation,
                                'identifier' => '',
                                'scheme' => '',
                                'uri' => '',
                            ]);
                        }
                    }
                }
            }
        }

        return $dataPublication;
    }

    /**
     * stores the version to the dataset
     * this entry is optional
     */
    public function mapVersion(array $metadata, DataPublication $dataPublication): DataPublication
    {
        if (isset($metadata['data']['attributes']['version'])) {
            $dataPublication->datacite_version = (($metadata['data']['attributes']['version']) != null ? $metadata['data']['attributes']['version'] : '');
        }

        return $dataPublication;
    }

    /**
     * stores the resource type to the dataset
     */
    public function mapResourceTypes(array $metadata, DataPublication $dataPublication): DataPublication
    {
        if (isset($metadata['data']['attributes']['types'])) {
            $resourceTypeEntry = $metadata['data']['attributes']['types'];

            $dataPublication->resource_type = $resourceTypeEntry['resourceType'];
            $dataPublication->resource_type_general = $resourceTypeEntry['resourceTypeGeneral'];
        }

        return $dataPublication;
    }

    /**
     * stores the contributors to the dataset
     * this entry is optional
     */
    public function mapContributors(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $dataciteContributors = $metadata['data']['attributes']['contributors'];

        if (count($dataciteContributors) > 0) {
            foreach ($dataciteContributors as $dataciteContributor) {
                $contributor = $dataPublication->contributors()->create([
                    'name' => $dataciteContributor['name'],
                    'type' => $dataciteContributor['contributorType'],
                    'first_name' => $dataciteContributor['givenName'] ?? '',
                    'last_name' => $dataciteContributor['familyName'] ?? '',
                    'name_type' => $dataciteContributor['nameType'] ?? '',
                ]);

                if (isset($dataciteContributor['nameIdentifiers']) && $dataciteContributor['nameIdentifiers'] > 0) {
                    foreach ($dataciteContributor['nameIdentifiers'] as $dataciteNameIdentifier) {
                        $contributor->nameIdentifiers()->create([
                            'identifier' => $dataciteNameIdentifier['nameIdentifier'],
                            'scheme' => $dataciteNameIdentifier['nameIdentifierScheme'],
                            'uri' => $dataciteNameIdentifier['schemeUri'] ?? '',
                        ]);
                    }
                }

                if (isset($dataciteContributor['affiliation']) && $dataciteContributor['affiliation'] > 0) {
                    foreach ($dataciteContributor['affiliation'] as $dataciteAffiliation) {
                        if(is_array($dataciteAffiliation)) {
                            $contributor->affiliations()->create([
                                'name' => $dataciteAffiliation['name'],
                                'identifier' => $dataciteAffiliation['affiliationIdentifier'] ?? '',
                                'scheme' => $dataciteAffiliation['affiliationIdentifierScheme'] ?? '',
                                'uri' => $dataciteAffiliation['schemeUri'] ?? '',
                            ]);
                        } else {
                            $contributor->affiliations()->create([
                                'name' => $dataciteAffiliation,
                                'identifier' => '',
                                'scheme' => '',
                                'uri' => '',
                            ]);
                        }
                    }
                }
            }
        }

        return $dataPublication;
    }

    /**
     * stores the size to the dataset
     * can be pages, or bytes
     * this entry is optional
     */
    public function mapSizes(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $sizes = $metadata['data']['attributes']['sizes'];

        if (count($sizes) > 0) {
            foreach ($sizes as $size) {
                $dataPublication->sizes()->create([
                    'size' => $size,
                ]);
            }
        }

        return $dataPublication;
    }

    /**
     * stores the format to the dataset
     * can be "application/xml" or "text/plain"
     * this entry is optional
     */
    public function mapFormats(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $formats = $metadata['data']['attributes']['formats'];

        if (count($formats) > 0) {
            foreach ($formats as $format) {
                $dataPublication->formats()->create([
                    'format' => $format,
                ]);
            }
        }

        return $dataPublication;
    }

    public function mapSubjects(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $subjects = $metadata['data']['attributes']['subjects'];

        if (count($subjects) > 0) {
            foreach ($subjects as $subject) {
                $dataPublication->subjects()->create([
                    'subject' => $subject['subject'],
                    'scheme_uri' => $subject['schemeUri'] ?? '',
                    'value_uri' => $subject['valueUri'] ?? '',
                    'subject_scheme' => $subject['subjectScheme'] ?? '',
                    'classification_code' => $subject['classificationCode'] ?? '',
                ]);
            }
        }

        return $dataPublication;
    }

    public function mapGeolocations(array $metadata, DataPublication $dataPublication): DataPublication
    {
        $geoData = $metadata['data']['attributes']['geoLocations'];

        $geometries = [];
        $features = [];

        $area = 0;

        foreach ($geoData as $geoEntry) {
            $locationName = '';
            if (array_key_exists('geoLocationPlace', $geoEntry)) {
                if( $geoEntry['geoLocationPlace'] !== '') {
                    $dataPublication->locations()->create([
                        'name' => $geoEntry['geoLocationPlace'],
                    ]);
                    //$dataset->addGeolocation($geoEntry['geoLocationPlace']);
                    $locationName = $geoEntry['geoLocationPlace'];
                }
            }

            foreach ($geoEntry as $key => $value) {
                if ($key === 'geoLocationPoint') {
                    $point = new Point(
                        (float) $value['pointLongitude'],
                        (float) $value['pointLatitude'],
                    );
                    $geometries[] = $point;

                    $features[] = new Feature(
                        $point,
                        ['name' => $locationName]
                    );
                } elseif ($key === 'geoLocationBox') {
                    $boundingBox = new BoundingBox(
                        $value['westBoundLongitude'],
                        $value['southBoundLatitude'],
                        $value['eastBoundLongitude'],
                        $value['northBoundLatitude']
                    );

                    $polygon = Polygon::createFromBoundingBox($boundingBox);
                    $geometries[] = $polygon;

                    $features[] = new Feature(
                        $polygon,
                        ['name' => $locationName]
                    );

                    $area += $polygon->area();

                } elseif ($key === 'geoLocationPolygon') {
                    $points = [];

                    foreach ($value as $point) {
                        if(isset($point['polygonPoint'])) {
                            $points[] = new Point(
                                (float)$point['polygonPoint']['pointLongitude'],
                                (float)$point['polygonPoint']['pointLatitude']
                            );
                        }
                    }

                    $polygon = new Polygon($points);
                    $geometries[] = $polygon;

                    $features[] = new Feature(
                        $polygon,
                        ['name' => $locationName]
                    );
                    $area += $polygon->area();
                }
            }
        }

        if (count($geometries) === 1) {
            /*
            $dataset->addLocationToExtras(
                json_encode($geometries[0])
            );
            */
        } elseif (count($geometries) > 1) {
            $collection = new Collection($geometries);
            /*
            $dataset->addLocationToExtras(
                json_encode($collection)
            );
            */
        }

        if (count($features) > 0) {
            $featureCollection = new FeatureCollection($features);
            $dataPublication->feature_collection = $featureCollection;
            //$dataset->msl_geojson_featurecollection = json_encode($featureCollection);
        }

        /**
         * Area calculated is just a rough proximation as projection is not taken into account
         */
        $dataPublication->surface_area = round($area * 100);
        //$dataset->msl_surface_area = round($area * 100);

        return $dataPublication;
    }
}
