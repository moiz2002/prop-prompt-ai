<?php

namespace App\Services\Ai;

use App\Contracts\AiClientInterface;
use Gemini\Laravel\Facades\Gemini;

class GeminiAiClient implements AiClientInterface
{
    public function __construct(
        protected string $model
    ) {
    }

    public function generateContent(string $prompt): string
    {
        $response = Gemini::generativeModel(model: $this->model)
            ->generateContent($prompt);

        return trim($response->text() ?? '');
    }
}
