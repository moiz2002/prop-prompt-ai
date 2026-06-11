<?php

namespace App\Providers;

use App\Contracts\AiClientInterface;
use App\Services\Ai\GeminiAiClient;
use App\Services\Ai\OpenApiAiClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AiClientInterface::class, function () {
            $driver = config('ai.driver', 'gemini');

            if ($driver === 'openapi') {
                return new OpenApiAiClient(
                    config('ai.openapi_api_key'),
                    config('ai.openapi_base_url'),
                    config('ai.openapi_model'),
                    (float) config('ai.openapi_temperature', 0.2),
                );
            }

            return new GeminiAiClient(config('ai.gemini_model'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
