<?php

namespace App\Services\Ai;

use App\Contracts\AiClientInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenApiAiClient implements AiClientInterface
{
    public function __construct(
        protected string $apiKey,
        protected string $baseUrl,
        protected string $model,
        protected float $temperature = 0.2,
    ) {
    }

    public function generateContent(string $prompt): string
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('OPENAPI_API_KEY is not configured.');
        }

        $response = Http::withToken($this->apiKey)
            ->accept('application/json')
            ->post(rtrim($this->baseUrl, '/') . '/responses', [
                'model' => $this->model,
                'input' => $prompt,
                'temperature' => $this->temperature,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenAPI request failed: ' . $response->body());
        }

        $payload = $response->json();

        if (isset($payload['output'][0]['content'][0]['text'])) {
            return trim($payload['output'][0]['content'][0]['text']);
        }

        if (isset($payload['choices'][0]['message']['content'])) {
            return trim($payload['choices'][0]['message']['content']);
        }

        if (isset($payload['choices'][0]['text'])) {
            return trim($payload['choices'][0]['text']);
        }

        throw new RuntimeException('OpenAPI response did not contain generated text.');
    }
}
