<?php

namespace App\Services;

use App\Contracts\AiClientInterface;
use App\Models\Property;

class PropertySearchService
{
    public function __construct(protected AiClientInterface $aiClient)
    {
    }

    public function search(string $searchQuery)
    {
        $prompt = "Analyze the user's real estate search query and convert it into structured search filters."
                . " Respond ONLY with a valid JSON object matching this schema:\n"
                . "{\n"
                . "  \"location\": \"extracted area name or null\",\n"
                . "  \"city\": \"extracted city name or null\",\n"
                . "  \"state\": \"extracted state/province or null\",\n"
                . "  \"country\": \"extracted country or null\",\n"
                . "  \"max_price\": \"extracted maximum numeric budget or null\",\n"
                . "  \"bedrooms\": \"extracted minimum bedrooms or null\",\n"
                . "  \"bathrooms\": \"extracted minimum bathrooms or null\",\n"
                . "  \"property_type\": \"extracted property type (apartment, duplex, house, penthouse, condo, townhouse, villa, studio, commercial, land) or null\"\n"
                . "}\n"
                . "Return ONLY the JSON object. Do not include markdown or explanations.\n"
                . "User Query: \"{$searchQuery}\"";

        $cleanText = trim($this->aiClient->generateContent($prompt));
        $filters = json_decode($cleanText, true);

        if (!is_array($filters)) {
            $filters = [];
        }
        // dd($filters);

        $query = Property::where('status', 'completed');

        if (!empty($filters['location'])) {
            $query->where('address', 'LIKE', '%' . $filters['location'] . '%');
        }

        if (!empty($filters['city'])) {
            $query->where('city', 'LIKE', '%' . $filters['city'] . '%');
        }

        if (!empty($filters['state'])) {
            $query->where('state', 'LIKE', '%' . $filters['state'] . '%');
        }

        if (!empty($filters['country'])) {
            $query->where('country', 'LIKE', '%' . $filters['country'] . '%');
        }

        if (!empty($filters['max_price'])) {
            $maxPrice = is_numeric($filters['max_price']) ? $filters['max_price'] : preg_replace('/[^0-9\.]/', '', $filters['max_price']);
            if ($maxPrice !== '') {
                $query->where('asking_price', '<=', $maxPrice);
            }
        }

        if (!empty($filters['bedrooms'])) {
            $bedrooms = (int) $filters['bedrooms'];
            $query->where('bedrooms', '>=', $bedrooms);
        }

        if (!empty($filters['bathrooms'])) {
            $bathrooms = (int) $filters['bathrooms'];
            $query->where('bathrooms', '>=', $bathrooms);
        }

        if (!empty($filters['property_type'])) {
            $query->where('property_type', $filters['property_type']);
        }

        return $query->get();
    }
}
