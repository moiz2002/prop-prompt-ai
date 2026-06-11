# Formless Real Estate

Lightweight Laravel app for extracting and searching real-estate listings using AI.

**Highlights**
- **AI-backed parsing & search**: Submit a free-form property description and the app extracts structured fields (name, address, city, state, country, bedrooms, bathrooms, price, asking_price, property_type).
- **Provider abstraction**: AI integration is abstracted behind `App\Contracts\AiClientInterface`. Concrete adapters live in `app/Services/Ai/` (Gemini and OpenAPI). Swap engines by setting `AI_DRIVER` in `config/ai.php` or your `.env`.
- **Async processing**: Property submissions are queued and processed in background jobs. The frontend polls job status and shows the completed property once available.
- **Search mapped by AI**: Natural language search queries are converted to structured filters by the AI and used to query saved properties.
- **Type-safe property types**: `app/Enums/PropertyType.php` centralizes allowed property type values (apartment, duplex, house, penthouse, condo, townhouse, villa, studio, commercial, land).
- **Rate-limited search**: The `/properties/search` route is throttled to prevent abuse; client shows friendly 429 messages.

**AI abstraction & swapping engines**
- Interface: `App\Contracts\AiClientInterface` defines `generateContent(string $prompt): string`.
- Gemini adapter: `App\Services\Ai\GeminiAiClient` (uses `google-gemini-php/laravel` facade).
- OpenAPI adapter: `App\Services\Ai\OpenApiAiClient` (uses `Http::withToken(...)` against an OpenAPI-compatible endpoint).
- Binding: `AppServiceProvider` binds the interface to the selected implementation based on `config('ai.driver')`.
- To switch engines, set in `.env`:

```
AI_DRIVER=gemini       # or "openapi"
GEMINI_MODEL=gemini-1.5-pro
OPENAPI_API_KEY=sk-...
OPENAPI_BASE_URL=https://api.openai.com/v1
OPENAPI_MODEL=gpt-4o-mini
OPENAPI_TEMPERATURE=0.2
```

**High-level flow**
1. Client POSTs `raw_input` to `POST /properties`.
2. Controller saves a DB row with `status='processing'` and returns `job_id` (202 Accepted).
3. `ProcessFormlessProperty` job dispatches and calls `PropertyParserService`, which uses the injected `AiClientInterface` to parse and update the property record.
4. Frontend polls `GET /properties/status/{jobId}` until `status === 'completed'` and displays the parsed property.

**Key routes**
- `GET /` — property index and search UI
- `GET /properties/create` — create property page
- `POST /properties` — submit new property (returns `job_id`)
- `GET /properties/status/{jobId}` — poll job status and receive completed property
- `GET /properties/search` — AI-powered search (throttled)

**Setup (developer)**
1. Install PHP deps: `composer install`
2. Copy `.env.example` → `.env` and configure DB + AI keys
3. Run migrations:

```bash
php artisan migrate
```

4. Seed sample properties:

```bash
php artisan db:seed --class=PropertySeeder
```

5. Start queue worker (processing background parsing jobs):

```bash
php artisan queue:work
```

6. Serve the app: `php artisan serve` (or use your preferred web server)

**Developer notes & next steps**
- The `property_type` is stored as a string and cast to `App\Enums\PropertyType` in the model — ensure values match the enum when updating from external sources.
- Consider adding UI feedback (spinner/countdown) while polling and exponential backoff for the polling logic.
- To add more AI providers, implement `AiClientInterface` and add provider creation logic in `AppServiceProvider`.

If you want, I can add example `.env` entries, a Postman collection, or a minimal Cypress test that covers the full submit→poll→display flow.
