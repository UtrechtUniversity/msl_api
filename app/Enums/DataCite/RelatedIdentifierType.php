<?php

namespace App\Enums\DataCite;

enum RelatedIdentifierType: string
{
    case ARK = 'ARK';
    case arXiv = 'arXiv';
    case bibcode = 'bibcode';
    case CSTR = 'CSTR';
    case DOI = 'DOI';
    case EAN13 = 'EAN13';
    case EISSN = 'EISSN';
    case Handle = 'Handle';
    case IGSN = 'IGSN';
    case ISBN = 'ISBN';
    case ISSN = 'ISSN';
    case ISTC = 'ISTC';
    case LISSN = 'LISSN';
    case LSID = 'LSID';
    case PMID = 'PMID';
    case PURL = 'PURL';
    case RAiD = 'RAiD';
    case RRID = 'RRID';
    case SWHID = 'SWHID';
    case UPC = 'UPC';
    case URL = 'URL';
    case URN = 'URN';
    case w3id = 'w3id';

    public static function tryFromScheme(string $value): ?static
    {

        $lowerCaseValue = trim(strtolower($value));
        return RelatedIdentifierType::tryFrom($lowerCaseValue);
    }

    public function getNormalizedValue(string $value): string
    {
        return match ($this) {
            self::DOI => str_starts_with($value, 'http') ? $value : 'https://doi.org/' . $value,
            default => $value
        };
    }
}
