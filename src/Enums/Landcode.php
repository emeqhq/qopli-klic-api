<?php

declare(strict_types=1);

namespace Qopli\KlicApi\Enums;

/**
 * De landen die het Kadaster in een adres aanneemt (GIA-POST-API v0.89). De naam is ISO 3166-1
 * alpha-2, de waarde alpha-3.
 */
enum Landcode: string
{
    case AL = 'ALB';
    case AT = 'AUT';
    case BE = 'BEL';
    case BG = 'BGR';
    case CH = 'CHE';
    case CY = 'CYP';
    case CZ = 'CZE';
    case DE = 'DEU';
    case DK = 'DNK';
    case ES = 'ESP';
    case EE = 'EST';
    case FI = 'FIN';
    case FR = 'FRA';
    case GB = 'GBR';
    case GR = 'GRC';
    case HR = 'HRV';
    case HU = 'HUN';
    case IE = 'IRL';
    case IS = 'ISL';
    case IT = 'ITA';
    case LT = 'LTU';
    case LU = 'LUX';
    case LV = 'LVA';
    case MK = 'MKD';
    case MT = 'MLT';
    case ME = 'MNE';
    case NL = 'NLD';
    case PL = 'POL';
    case PT = 'PRT';
    case RO = 'ROU';
    case RS = 'SRB';
    case SK = 'SVK';
    case SI = 'SVN';
    case SE = 'SWE';
    case TR = 'TUR';
}
