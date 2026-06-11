<?php

namespace App\Enums;

enum PropertyType: string
{
    case APARTMENT = 'apartment';
    case DUPLEX = 'duplex';
    case HOUSE = 'house';
    case PENTHOUSE = 'penthouse';
    case CONDO = 'condo';
    case TOWNHOUSE = 'townhouse';
    case VILLA = 'villa';
    case STUDIO = 'studio';
    case COMMERCIAL = 'commercial';
    case LAND = 'land';
    case LOFT = 'loft';

    public function label(): string
    {
        return match($this) {
            self::APARTMENT => 'Apartment',
            self::DUPLEX => 'Duplex',
            self::HOUSE => 'House',
            self::PENTHOUSE => 'Penthouse',
            self::CONDO => 'Condo',
            self::TOWNHOUSE => 'Townhouse',
            self::VILLA => 'Villa',
            self::STUDIO => 'Studio',
            self::COMMERCIAL => 'Commercial',
            self::LAND => 'Land',
            self::LOFT => 'Loft'
        };
    }
}
