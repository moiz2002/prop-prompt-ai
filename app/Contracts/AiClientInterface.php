<?php

namespace App\Contracts;

interface AiClientInterface
{
    public function generateContent(string $prompt): string;
}
