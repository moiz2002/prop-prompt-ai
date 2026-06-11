<?php

namespace App\Services;

use App\Contracts\AiClientInterface;
use App\Models\Property;

class PropertyParserService
{
    public function __construct(protected AiClientInterface $aiClient)
    {
    }

    public function parseAndInsert(string $rawText, string $jobId)
    {
        $prompt = "You are a real estate data extraction expert. Analyze the following property pitch and extract key details."
                . " You MUST respond with a valid JSON object matching this schema precisely:\n"
                . "{\n"
                . "  \"name\": \"string or null if missing\",\n"
                . "  \"address\": \"string or null if missing\",\n"
                . "  \"city\": \"string or null if missing\",\n"
                . "  \"state\": \"string or null if missing\",\n"
                . "  \"country\": \"string or null if missing\",\n"
                . "  \"price\": \"numeric value or null\",\n"
                . "  \"asking_price\": \"numeric value or null\",\n"
                . "  \"bedrooms\": \"numeric value or null\",\n"
                . "  \"bathrooms\": \"numeric value or null\",\n"
                . "  \"property_type\": \"one of: apartment, duplex, house, penthouse, condo, townhouse, villa, studio, commercial, land, loft or null\"\n"
                . "}\n"
                . "Do not include any backticks or markdown. Return ONLY raw JSON text.\n"
                . "Property Pitch: \"{$rawText}\"";

        try {
            $cleanText = trim($this->aiClient->generateContent($prompt));
            $cleanData = json_decode($cleanText, true);

            if (!is_array($cleanData)) {
                throw new \RuntimeException('AI response returned invalid JSON for property parse.');
            }

            Property::where('job_id', $jobId)->update([
                'name' => $cleanData['name'] ?? null,
                'address' => $cleanData['address'] ?? null,
                'city' => $cleanData['city'] ?? null,
                'state' => $cleanData['state'] ?? null,
                'country' => $cleanData['country'] ?? null,
                'price' => $cleanData['price'] ?? null,
                'asking_price' => $cleanData['asking_price'] ?? null,
                'bedrooms' => $cleanData['bedrooms'] ?? null,
                'bathrooms' => $cleanData['bathrooms'] ?? null,
                'property_type' => $cleanData['property_type'] ?? null,
                'status' => 'completed',
            ]);
        } catch (\Exception $e) {
            Property::where('job_id', $jobId)->update(['status' => 'failed']);
            throw $e;
        }
    }
}
