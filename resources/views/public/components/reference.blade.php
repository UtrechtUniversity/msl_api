{{-- 
Input

 identifier =  {
    schemeUri = string,
    schemeType = string,
    relationType = string,
    relatedIdentifier = string,
    relatedIdentifierType = string,
    relatedMetadataScheme = string
    }
--}}

@php
    $relatedId = $relatedidentifier->msl_related_identifier;
    $relatedIdType = $relatedidentifier->msl_related_identifier_type;
    $relatedIdScheme = App\Enums\Schemes\IdSchemes\RelatedIdScheme::tryFromScheme($relatedIdType);
    // If there is no correspondence between the type and our list of schemes, we don't want to trouble the user with it.
    // This is something we have to handle in the backend.
    $normalizedRelatedId = $relatedIdScheme !== null ? $relatedIdScheme->getNormalizedValue($relatedId) : $relatedId;
@endphp
@include('public.components.list-views.table-list', [
    'entries' => [
        'Identifier' => $normalizedRelatedId,
        'Identifier Type' => $relatedIdType,
        'Relation Type' => $relatedidentifier->msl_related_identifier_relation_type,
    ],
    'withKeys' => true,
    'wordBreakContent' => true,
])
