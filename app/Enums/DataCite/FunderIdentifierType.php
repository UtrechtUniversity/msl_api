<?php

namespace App\Enums\DataCite;

enum FunderIdentifierType: string
{
    case CrossrefFunderID = 'Crossref Funder ID';
    case GRID = 'GRID';
    case ISNI = 'ISNI';
    case ROR = 'ROR';
    case Other = 'Other';
}
