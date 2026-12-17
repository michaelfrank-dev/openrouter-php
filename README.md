# OpenRouter PHP SDK


A framework-agnostic, strictly typed PHP SDK for the OpenRouter API. Fully compliant with PSR-12 coding standards, leveraging PSR-18 HTTP Client and PSR-17 HTTP Factory standards for interoperability.

This is an *unofficial*, community-maintained PHP SDK for the OpenRouter API. It is not maintained by OpenRouter.


## Features

- Pure PSR-18 / PSR-17 Dependency Injection
- Static analysis typing (PHPStan level 9, Psalm level 1)
- Request-side extensible wrappers (no hardcoded enums for API-extensible keys)
- Immutable option and request configurations
- Fully supports completions, streaming, decisions, embeddings, reranking, speech, transcriptions, image generation, and key checking
- OpenRouter-native features: routing preferences, fallback models, server tools (Web Search & Fetch)
- Strict client-side request validation (e.g., verifying mutually exclusive search engine constraints)
- Built-in Response Metadata & Rate limit tracking


> [!NOTE]
> This SDK does not yet have all OpenRouter endpoints and options implemented. Currently implemented features and endpoints include:
> - **Chat Completions:** Standard completions (`completions`) and real-time SSE streaming (`streamCompletions`).
> - **Responses API:** Stateless responses (`responses`) and event-based SSE streaming (`streamResponses`) with model fallbacks, reasoning, structured outputs, and server/client tools.
> - **Anthropic Messages API:** Anthropic-compatible messages (`messages`) and SSE streaming (`streamMessages`) with `fallbacks` (`[{ "model": "..." }]`), `models`, extended thinking, tool use, and `anthropic-version` header control.
> - **Decisions API:** Deterministic System One judgments (`noul`, `predicate`, `choice`, `score`, `box`) and typed value extractions (`extract_*`, `multi_extract_*`) with multimodal `assets`, fail-closed answer helpers, and trace observability (`decisions`).
> - **Provider Routing & Fallbacks:** Model fallbacks, provider sorting (price, throughput, latency), percentile cutoffs, max pricing, and service tier selection (`ServiceTier`).
> - **Server-Side Tools:** Model-driven Web Search (`OpenRouterWebSearchTool`), Web Fetch (`OpenRouterWebFetchTool`), Image Generation (`OpenRouterImageGenerationTool`), and SpaceXAI X Search (`SpaceXXSearchTool`).
> - **Routing-Level Grounding & Filters:** Model-agnostic web search options (`WebSearchOptions`) and X/Twitter search filtering (`XSearchFilter`).
> - **Client-Side Tool Calling:** Function definitions (`ToolDefinition`) and multi-turn tool message handling.
> - **Models & Endpoints Discovery:** Listing and querying models (`models`), per-model provider endpoints & service tiers (`modelEndpoints`), image generation models catalog (`imageModels`), and image endpoint capabilities & pricing (`imageModelEndpoints`).
> - **Text Embeddings:** Generating vector embeddings (`embeddings`).
> - **Document Reranking:** Scoring and reordering documents based on search queries (`rerank`).
> - **Audio (Speech & Transcriptions):** Text-to-speech synthesis with direct file export (`speech`) and audio file transcription (`transcriptions`).
> - **Image Generation:** Standalone text-to-image generation (`images`) and streaming generation events (`streamImages`).
> - **Account & Generation Analytics:** Checking credit balance (`credits`) and looking up generation stats by ID (`generation`).
> - **Batch Processing:** Submitting asynchronous batch inference requests (`submitBatch`), retrieving progress and inline results (`batch`), listing workspace batches with filters (`batches`), and deleting terminal batches (`deleteBatch`).
> - **Response Metadata & Rate Limits:** Automatic extraction of request IDs and rate limit headers (`X-RateLimit-*`).


## Installation

Install the package via Composer:

```bash
composer require michaelfrank-dev/openrouter-php
```

Make sure you have a PSR-18 HTTP client (like Guzzle) and PSR-17 factories installed:

```bash
composer require guzzlehttp/guzzle guzzlehttp/psr7
```

---

## Usage Examples

> [!TIP]
> For local development and testing, create a dedicated API key with a low credit/spending limit in your [OpenRouter Key Settings](https://openrouter.ai/settings/keys) to limit financial exposure.

### Initialization via Discovery

```php
use MichaelFrank\OpenRouter\Client\OpenRouterFactory;

// Automatically discovers PSR-18 and PSR-17 implementations
$client = OpenRouterFactory::create(
    apiKey: $_ENV['OPENROUTER_API_KEY'],
    siteUrl: 'https://myapp.com',
    siteName: 'My Application'
);
```

### Provider Sort by Price

```php
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\ProviderSort;

$request = new CompletionRequest(
    model: '~openai/gpt-mini-latest',
    messages: [new UserMessage('Write a short poem about Rio de Janeiro.')],
    options: (new CompletionOptions())
        ->withProviderPreferences(
            new ProviderPreferences(sort: new ProviderSort(ProviderSort::PRICE))
        ),
);

$response = $client->completions($request);
echo $response->getFirstChoice()->message->content;
```

### Latency/Throughput Constraints and Max Price

```php
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\PercentileCutoffs;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\ProviderSort;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\ProviderSortConfig;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\ProviderSortPartition;

$provider = new ProviderPreferences(
    order: ['anthropic', 'openai'],
    sort: new ProviderSortConfig(
        by: new ProviderSort(ProviderSort::THROUGHPUT),
        partition: new ProviderSortPartition(ProviderSortPartition::MODEL),
    ),
    preferredMinThroughput: new PercentileCutoffs(p50: 100.0),
    preferredMaxLatency: new PercentileCutoffs(p50: 0.5, p99: 2.0),
    maxPrice: ['prompt' => '0.55', 'completion' => '5.65'],
);
```

### Fallback / Multi-model Routing

OpenRouter automatically tries fallback models in priority order if the primary model fails due to downtime, rate-limiting, context length validation errors, or content moderation refusals.

```php
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;

// 1. Ordered models list only (serializes as {"models": [...]})
$request = CompletionRequest::fromModels(
    models: ['~openai/gpt-mini-latest', '~anthropic/claude-haiku-latest'],
    messages: [new UserMessage('How is it going?')],
);

// Shorthand equivalent: passing an array to $model also serializes as {"models": [...]}
// $request = new CompletionRequest(
//     model: ['~openai/gpt-mini-latest', '~anthropic/claude-haiku-latest'],
//     messages: [new UserMessage('How is it going?')],
// );

// 2. Primary model + ordered fallbacks (serializes as {"model": "...", "models": [...]})
$requestWithPrimary = (new CompletionRequest(
    model: '~openai/gpt-mini-latest',
    messages: [new UserMessage('How is it going?')],
))->withFallbackModels(['~anthropic/claude-haiku-latest', 'gryphe/mythomax-l2-13b']);

$response = $client->completions($requestWithPrimary);

// Inspect which model actually served (and billed) the request
echo 'Served by: ' . $response->model . "\n";
echo $response->getFirstChoice()?->message->content;
```

> [!NOTE]
> - **Pricing & `:free` models:** Requests are billed using the model that ultimately served the response (`$response->model`). If a `:free` model is followed by a paid model and OpenRouter falls back to the paid model, you are billed at the paid model's rate. To keep a request free, list only `:free` models.
> - **Model fallbacks vs. provider fallbacks:** `models` / `withFallbackModels()` fails over across **different models**, whereas `ProviderPreferences::$allowFallbacks` controls failover across **upstream providers** serving the same model.
> - **Server-side limits & ID validation:** OpenRouter currently accepts **at most 3 items** in the `models` array and validates that every listed model ID exists in its catalog before routing. Exceeding 3 items or passing an unknown model ID returns HTTP 400 (`ApiRequestException`) rather than triggering failover. The SDK intentionally leaves the item-count limit to the server so future limit increases work without an SDK upgrade.

### Responses API (`POST /responses`)

The stateless OpenRouter Responses API supports single-model and ordered fallback routing, instructions, reasoning, structured outputs, server/client tools, and event-based SSE streaming:

```php
use MichaelFrank\OpenRouter\Requests\Responses\ResponsesRequest;

// Standard call with primary model + ordered fallback models
$request = (new ResponsesRequest(
    model: '~openai/gpt-mini-latest',
    input: 'Summarize the benefits of PSR-18 HTTP clients in 2 sentences.',
    instructions: 'Be concise and technical.',
    maxOutputTokens: 200,
))->withFallbackModels(['~anthropic/claude-haiku-latest']);

$response = $client->responses($request);
echo 'Served by: ' . $response->model . "\n";
echo $response->getOutputText() ?? '';

// Or use an ordered models list directly:
// $request = ResponsesRequest::fromModels(['~openai/gpt-mini-latest', '~anthropic/claude-haiku-latest'], 'Hello!');

// Streaming Responses API events (SSE)
foreach ($client->streamResponses($request) as $event) {
    if ($event->type === 'response.output_text.delta' && $event->delta !== null) {
        echo $event->delta;
    } elseif ($event->type === 'response.completed' && $event->response !== null) {
        echo "\nTokens: " . ($event->response->usage?->totalTokens ?? 0) . "\n";
    }
}
```

### Anthropic Messages API (`POST /messages`)

OpenRouter's Anthropic-compatible Messages endpoint supports native `fallbacks` (`[{ "model": "..." }]`), ordered `models` routing, extended `thinking`, tool use, and Anthropic SSE streaming:

```php
use MichaelFrank\OpenRouter\Requests\Anthropic\AnthropicMessageRequest;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;

// Primary model + Anthropic-native fallbacks (mutually exclusive with `models`)
$request = (new AnthropicMessageRequest(
    model: '~anthropic/claude-sonnet-latest',
    maxTokens: 256,
    messages: [new UserMessage('Explain model fallbacks in one sentence.')],
    system: 'Be concise.',
))->withFallbacks(['~anthropic/claude-haiku-latest', '~openai/gpt-mini-latest']);

$response = $client->messages($request);
echo 'Served by: ' . $response->model . "\n";
echo $response->getText() ?? '';

// Or use an ordered `models` list directly:
// $request = AnthropicMessageRequest::fromModels(['~anthropic/claude-haiku-latest', '~openai/gpt-mini-latest'], 256, [new UserMessage('Hi!')]);

// Streaming Anthropic SSE events
foreach ($client->streamMessages($request) as $event) {
    if ($event->type === 'content_block_delta' && $event->textDelta !== null) {
        echo $event->textDelta;
    } elseif ($event->type === 'message_delta' && $event->usage !== null) {
        echo "\nOutput tokens: " . ($event->usage->outputTokens ?? 0) . "\n";
    }
}
```

> [!NOTE]
> OpenRouter currently enforces a server-side maximum of **3 entries** in `fallbacks` or `models`, requires a primary `model` string on every `/messages` request (so `AnthropicMessageRequest::fromModels()` automatically populates `model` from the first entry), rejects requests combining both `fallbacks` and `models`, and rejects per-fallback parameter overrides (such as `max_tokens` or `thinking`) inside `fallbacks`. The SDK models each fallback entry via `AnthropicFallback` (`{"model": "..."}`) and prevents invalid `fallbacks` + `models` combinations client-side.

### Service Tiers (Cost & Latency Tradeoffs)

OpenRouter supports multiple capacity tiers (`default`, `flex`, `priority`/`fast`, and `ultrafast`). Use the extensible `ServiceTier` wrapper in `CompletionOptions` when you want to request a specific tier explicitly, and inspect `$response->serviceTier` (or `$chunk->serviceTier` in streaming) to see which tier actually served the request:

```php
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\ServiceTier;

// Explicit tier request (recommended when the tier itself matters, e.g. flex pricing)
$request = new CompletionRequest(
    model: 'openai/gpt-5-mini',
    messages: [new UserMessage('Summarize the tradeoffs between latency and cost.')],
    options: (new CompletionOptions())
        ->withServiceTier(ServiceTier::FLEX)
        ->withProviderPreferences(new ProviderPreferences(only: ['openai'])),
);

$response = $client->completions($request);
echo 'Served by tier: ' . ($response->serviceTier ?? 'unknown');
```

**Choosing between routing options:**
- **`:nitro` / `:floor` model variants** (e.g. `openai/gpt-5:nitro`, `openai/gpt-5:floor`): recommended starting point for most workloads; tier endpoints compete on throughput (`:nitro`) or price (`:floor`) and only serve if they win.
- **`ServiceTier` (`service_tier` parameter)**: pins a preferred tier (`ServiceTier::DEFAULT`, `ServiceTier::FLEX`, `ServiceTier::PRIORITY`, `ServiceTier::FAST`, `ServiceTier::ULTRAFAST`, or any future string via `ServiceTier::fromString()`).
- **Tier slugs in `ProviderPreferences`** (`$only` / `$order`, e.g. `['openai/fast']` or `['openai/ultrafast']`): targets a specific provider's tier endpoint directly.

### Filtering and Querying Models list

```php
use MichaelFrank\OpenRouter\Requests\ModelListQuery;
use MichaelFrank\OpenRouter\Requests\ModelListSort;

$models = $client->models(
    new ModelListQuery(
        sort: new ModelListSort(ModelListSort::THROUGHPUT_HIGH_TO_LOW),
        outputModalities: 'text',
    ),
);

// Discover Decisions models that accept image inputs
$decisionModels = $client->models(
    new ModelListQuery(
        outputModalities: 'decisions',
        inputModalities: 'image',
    ),
);
```

### Decisions API (Judgments & Value Extractions)

Use `decisions()` (`POST /api/v1/decisions`) to evaluate application `state` against typed judgment questions (`noul`, `predicate`, `choice`, `score`, `box`) and value extraction questions (`extract_*`, `multi_extract_*`) in a single deterministic request:

```php
use MichaelFrank\OpenRouter\Enums\DecisionAnswerType;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionQuestion;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionsRequest;

$request = new DecisionsRequest(
    model: 'typesafe/jev-1.14',
    state: 'Customer support ticket: My corporate card upgrade failed with ERR_CARD_DECLINED and my invoice is overdue.',
    questions: [
        'is_churn_risk' => DecisionQuestion::noul(
            instructions: 'Is this customer expressing intent to cancel their account?',
        ),
        'department' => DecisionQuestion::choice(
            criteria: [
                'billing' => 'Invoices, credit card charges, upgrades, and payment issues.',
                'technical_support' => 'API bugs, latency, SDK crashes, and integration failures.',
                'sales' => 'Enterprise contracts, custom volume pricing, and RFPs.',
            ],
            instructions: 'Which department should handle this ticket?',
        ),
        'urgency' => DecisionQuestion::score(
            criteria: [
                'Low priority: general inquiry or cosmetic issue',
                'Medium priority: normal workflow blocked but workaround exists',
                'High priority: critical revenue or account access blocked',
            ],
            instructions: 'How urgent is this customer issue?',
        ),
    ],
);

$response = $client->decisions($request);

// Fail closed: throws ApiResponseException if the answer is missing, refused, or has an unexpected type
$department = $response->requireAnswer('department', DecisionAnswerType::Choice);
$churnRisk = $response->requireAnswer('is_churn_risk', DecisionAnswerType::Noul);
echo sprintf("Route to %s (churn p=%.2f)\n", $department->choice, $churnRisk->noul);
```

Value questions (`extract_*` / `multi_extract_*`), reusable base64 `assets` (PNG, JPEG, WebP, PDF), `referenceDate`, and provider-specific `ProviderPreferences::$options` (such as Cloudflare `include_quantiles`) are also supported:

```php
use MichaelFrank\OpenRouter\Enums\DecisionAnswerType;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionAsset;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionQuestion;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionsRequest;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;

$request = new DecisionsRequest(
    model: 'cloudflare/clairic',
    state: 'Evaluate invoice receipt_front issued on Sep 2, net 30, total $1080.',
    questions: [
        'total' => DecisionQuestion::extractNumber('Total amount', unit: 'USD', decimals: 2),
        'days_to_pay' => DecisionQuestion::extractEstimate(min: 0, max: 120, unit: 'day'),
    ],
    assets: [
        'receipt_front' => DecisionAsset::image($base64Png),
    ],
    referenceDate: '2026-09-02',
    provider: (new ProviderPreferences())->withOptions([
        'cloudflare' => ['include_quantiles' => true],
    ]),
);

$response = $client->decisions($request);
$total = $response->requireAnswer('total', DecisionAnswerType::ExtractNumber);
// Optional supporting excerpts (when returned by the provider) are available via $answer->evidence
```

### Inspecting Model Endpoints & Available Service Tiers

Use `modelEndpoints(string $author, string $slug)` to inspect per-provider deployments, pricing, quantization, and available `serviceTier` / `tag` values before routing:

```php
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\ServiceTier;

$endpointsResponse = $client->modelEndpoints('openai', 'gpt-6.2-sol');

foreach ($endpointsResponse->findByServiceTier(ServiceTier::PRIORITY) as $endpoint) {
    echo sprintf(
        "%s (%s) — prompt=%s, completion=%s\n",
        $endpoint->providerName,
        $endpoint->tag ?? 'n/a',
        $endpoint->pricing?->prompt ?? 'n/a',
        $endpoint->pricing?->completion ?? 'n/a',
    );
}

// Pin a discovered tier endpoint tag directly in ProviderPreferences
$priorityEndpoints = $endpointsResponse->findByServiceTier(ServiceTier::PRIORITY);
if ($priorityEndpoints !== [] && $priorityEndpoints[0]->tag !== null) {
    $providerPrefs = new ProviderPreferences(only: [$priorityEndpoints[0]->tag]);
}
```

### Server-Side Tools (Web Search, Fetch & Image Generation)

OpenRouter supports server-side tools that allow the model to interact directly with web content. 

> [!NOTE]
> **Key Difference between Server-Side Tools (6a) and Routing Options (6b):**
> * **Server-Side Tools (6a)** are **agentic**. The model decides dynamically during generation if and when it needs to run a web search or fetch a URL, constructing the query or URL based on context.
> * **Routing-Level Grounding & Filters (6b)** are **pre-configured**. They pre-inject search context before the model starts generating, or apply static platform-wide filters (like X/Twitter filtering constraints for Grok) without requiring tool-calling logic from the model.

#### Web Search Server Tool

Pass `OpenRouterWebSearchTool` to give the model real-time search capabilities. It supports customizable parameters for engines like Exa, Parallel, Perplexity, or native provider search:

```php
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\Tools\OpenRouterWebSearchTool;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\SearchContextSize;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\WebSearchEngine;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\UserLocation;

$request = new CompletionRequest(
    model: '~anthropic/claude-haiku-latest',
    messages: [new UserMessage('Historical landmarks and tourist sites to visit in Recife')],
    options: new CompletionOptions(
        tools: [
            new OpenRouterWebSearchTool(
                engine: new WebSearchEngine(WebSearchEngine::EXA), // exa, auto, native, firecrawl, parallel, perplexity
                maxResults: 5,                                     // results per search call
                maxTotalResults: 15,                               // max cumulative results across searches
                searchContextSize: new SearchContextSize(SearchContextSize::MEDIUM), // low, medium, high
                maxCharacters: 2000,                               // exact max characters of content per result
                allowedDomains: ['wikipedia.org', 'reddit.com'],   // restrict search to these domains
                excludedDomains: ['pinterest.com'],                   // exclude these domains
                userLocation: new UserLocation(                    // geographic bias for search results (does not inject context into reasoning)
                    city: 'Belo Horizonte',
                    region: 'Minas Gerais',
                    country: 'Brazil',
                    timezone: 'America/Sao_Paulo'
                ),
                maxUses: 3,                                        // cap the number of searches model can perform
                xSearch: true                                      // enable X/Twitter search for SpaceXAI/Grok (or pass XSearchFilter)
            )
        ]
    )
);

$response = $client->completions($request);
```

> [!NOTE]
> The `userLocation` parameter only geographically biases the search engine results (currently supported by native provider search). It does not inject location context into the model's reasoning.

> [!IMPORTANT]
> **Domain Filtering Engine Compatibility:**
> - **Exa:** Supports specifying both `allowedDomains` and `excludedDomains` simultaneously.
> - **Parallel, Firecrawl, and Perplexity:** Treat `allowedDomains` and `excludedDomains` as **mutually exclusive**. The SDK throws a `ValidationException` if you attempt to specify both in the same request.
> - **Native:** Support depends on the specific provider (many native provider search models do not support domain filtering).

#### Web Fetch Server Tool

Pass `OpenRouterWebFetchTool` to fetch the contents of a specific URL directly during completion:

```php
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\Tools\OpenRouterWebFetchTool;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\WebFetchEngine;

$request = new CompletionRequest(
    model: '~openai/gpt-mini-latest',
    messages: [new UserMessage('Analyze the content on this webpage.')],
    options: new CompletionOptions(
        tools: [
            new OpenRouterWebFetchTool(
                engine: new WebFetchEngine(WebFetchEngine::AUTO),
                url: 'https://example.com',
                maxContentTokens: 1000,
                allowedDomains: ['example.com'],
                blockedDomains: ['irrelevant-site.com'],           // filter out domains not relevant to the search
                maxUses: 2
            )
        ]
    )
);

$response = $client->completions($request);
```

> [!NOTE]
> For the Web Fetch tool, `allowedDomains` restricts URL retrieval to only those specific domains, while `blockedDomains` explicitly rejects matching URLs. Both parameters can be defined simultaneously to establish precise boundary controls.



#### Image Generation Server Tool

Pass `OpenRouterImageGenerationTool` to allow any supported model to dynamically generate images during completion:

```php
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\Tools\OpenRouterImageGenerationTool;
use MichaelFrank\OpenRouter\Enums\ImageQuality;
use MichaelFrank\OpenRouter\Enums\ImageBackground;
use MichaelFrank\OpenRouter\Enums\ImageOutputFormat;

$request = new CompletionRequest(
    model: 'openai/gpt-5.2',
    messages: [new UserMessage('Create an image of a futuristic city at sunset')],
    options: new CompletionOptions(
        tools: [
            new OpenRouterImageGenerationTool(
                model: 'openai/gpt-image-2', // which image generation model to use
                quality: ImageQuality::High,  // Auto, Low, Medium, High
                aspectRatio: '16:9',
                size: '1024x1024',
                background: ImageBackground::Transparent, // Auto, Transparent, Opaque
                outputFormat: ImageOutputFormat::Png, // Png, Jpeg, Webp, Svg
                outputCompression: 85,
                moderation: 'auto'
            )
        ]
    )
);

$response = $client->completions($request);
```

### Model-Agnostic Web Search Options & Filters (Routing Level)

For native provider grounding/web search context size control:

```php
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\SearchContextSize;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\WebSearchOptions;

$request = new CompletionRequest(
    model: '~deepseek/deepseek-v4-flash-latest',
    messages: [new UserMessage('What are the latest developments in quantum computing?')],
    options: (new CompletionOptions())
        ->withWebSearchOptions(
            new WebSearchOptions(new SearchContextSize(SearchContextSize::LOW))
        )
);

$response = $client->completions($request);
```

#### X/Twitter Search with SpaceXAI Grok Models

To enable X/Twitter search for SpaceXAI Grok models, configure `xSearch` on `OpenRouterWebSearchTool`. You can enable X Search with no filters (using `true` or `new XSearchFilter()`), or specify filters (`allowedXHandles`, `excludedXHandles`, `fromDate`, `toDate`) to limit which posts are fetched:

```php
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\XSearchFilter;
use MichaelFrank\OpenRouter\Requests\Tools\OpenRouterWebSearchTool;

// With search filters:
$request = new CompletionRequest(
    model: '~x-ai/grok-latest',
    messages: [new UserMessage('What did OpenRouter announce this year?')],
    options: new CompletionOptions(
        tools: [
            new OpenRouterWebSearchTool(
                xSearch: new XSearchFilter(
                    allowedXHandles: ['OpenRouterAI'],
                    fromDate: '2026-01-01',
                    toDate: '2026-06-01',
                    enableImageUnderstanding: true,
                    enableVideoUnderstanding: false
                )
            )
        ]
    )
);

$response = $client->completions($request);

// Enable X Search with no filters:
$options = new CompletionOptions(
    tools: [
        new OpenRouterWebSearchTool(
            xSearch: true // or: XSearchFilter::enabled()
        )
    ]
);
```

On the Responses API (or completions), you can also pass SpaceXAI's native tool directly:

```php
use MichaelFrank\OpenRouter\Requests\Tools\SpaceXXSearchTool;

// Direct SpaceXAI { "type": "x_search" } tool:
$options = new CompletionOptions(
    tools: [
        new SpaceXXSearchTool()
    ]
);
```

> [!NOTE]
> If you use the `web` plugin instead of server tools, the same configuration goes on the plugin: `plugins: [['id' => 'web', 'x_search' => XSearchFilter::enabled()]]`.

> [!WARNING]
> **SpaceXAI Pricing & Top-Level Filter Deprecation:**
> - **Default behavior**: Web Search requests only perform web search unless `xSearch` is explicitly configured. You are not charged for X Search if it is not enabled.
> - **Pricing**: X Search is billed at $5 per 1,000 posts fetched and $10 per 1,000 user profiles fetched (filters limit fetched posts, which limits cost).
### Reasoning Tokens & Thinking Models

For models that support reasoning/thinking tokens (such as OpenAI o-series, Anthropic Claude thinking, DeepSeek-R1, and Gemini 3), OpenRouter provides a unified interface to control reasoning effort, token budgets, and output visibility.

#### Controlling Reasoning in Requests

Use `ReasoningConfig` directly or fluent builder methods on `CompletionOptions`:

```php
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningConfig;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningContext;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningEffort;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningMode;

// Control reasoning effort level (e.g. OpenAI, Grok, Claude, Gemini 3)
$options = (new CompletionOptions())
    ->withReasoningEffort(ReasoningEffort::HIGH);

// Control reasoning token budget (e.g. Anthropic, Gemini, Qwen)
$options = (new CompletionOptions())
    ->withReasoningTokens(2000);

// Advanced configuration (exclude tokens from response, context mode, pro mode)
$options = (new CompletionOptions())
    ->withReasoning(new ReasoningConfig(
        effort: ReasoningEffort::HIGH,
        exclude: true, // Compute reasoning internally without including text in response
        context: ReasoningContext::ALL_TURNS, // Reference reasoning from all conversation turns
        mode: ReasoningMode::PRO // Route to pro reasoning variant
    ));

// Remove reasoning configuration
$options = $options->withoutReasoning();
```

#### Accessing Reasoning in Responses

In both standard completions and streaming delta chunks, plaintext reasoning and structured reasoning details are available:

```php
$response = $client->completions($request);
$message = $response->getFirstChoice()->message;

// Plaintext reasoning string
echo "Reasoning: " . ($message->reasoning ?? 'None') . "\n";
echo "Content: " . ($message->content ?? '') . "\n";

// Structured reasoning blocks (summary, encrypted, or text)
foreach ($message->reasoningDetails as $detail) {
    echo "Type: {$detail->type}\n";
    if ($detail->summary !== null) {
        echo "Summary: {$detail->summary}\n";
    }
    if ($detail->text !== null) {
        echo "Text: {$detail->text}\n";
    }
}
```

#### Preserving Reasoning in Multi-Turn Tool Calling

When working with reasoning models and tool calls, preserving the model's reasoning blocks across turns ensures continuity in the model's chain-of-thought:

```php
use MichaelFrank\OpenRouter\Requests\Messages\AssistantMessage;
use MichaelFrank\OpenRouter\Requests\Messages\ToolMessage;

$messages = [
    new UserMessage("What's the weather in Boston?"),
    new AssistantMessage(
        content: $message->content,
        toolCalls: $message->toolCalls, // Preserves tool call requests
        reasoning: $message->reasoning, // Preserves plaintext thinking
        reasoningDetails: $message->reasoningDetails // Preserves encrypted or structured blocks
    ),
    new ToolMessage(
        content: '{"temperature": 45, "condition": "rainy"}',
        toolCallId: $message->toolCalls[0]->id
    ),
];
```

### Forward-Compatible Arbitrary Body Parameters

OpenRouter frequently releases new provider bypasses, experimental flags, and beta features. To ensure your application is never blocked waiting for an SDK update, you can pass arbitrary top-level body parameters using `$extraParameters`:

```php
$options = (new CompletionOptions())
    ->withExtraParameter('provider_bypass', true)
    ->withExtraParameters([
        'custom_routing_flag' => 'value',
    ]);
```

### Streaming Response Chunks (Guzzle Example)

To stream completions, pass a non-buffering client (configured with `'stream' => true` in Guzzle) to the factory:

```php
use GuzzleHttp\Client as GuzzleClient;
use MichaelFrank\OpenRouter\Client\OpenRouterFactory;
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;

// Make sure to configure Guzzle with stream => true to disable response buffering
$httpClient = new GuzzleClient(['stream' => true]);

$client = OpenRouterFactory::create(
    apiKey: $_ENV['OPENROUTER_API_KEY'],
    httpClient: $httpClient
);

$request = new CompletionRequest(
    model: 'meta-llama/llama-3-8b-instruct',
    messages: [new UserMessage('Write a poem about the Saci-Pererê, a mischievous Brazilian folklore character.')]
);

$chunks = $client->streamCompletions($request);

foreach ($chunks as $chunk) {
    echo $chunk->choices[0]->delta->content ?? '';
}
```

### Text Embeddings

```php
use MichaelFrank\OpenRouter\Requests\EmbeddingRequest;

$request = new EmbeddingRequest(
    model: 'text-embedding-3-small',
    input: 'Feijoada is one of the most traditional dishes in Brazilian cuisine.'
);

$response = $client->embeddings($request);

foreach ($response->data as $item) {
    // $item->embedding is an array of floats
    print_r($item->embedding);
}
```

### Reranking Documents

```php
use MichaelFrank\OpenRouter\Requests\RerankRequest;

$request = new RerankRequest(
    model: 'cohere/rerank-english-v3.0',
    query: 'What is the capital of Brazil?',
    documents: [
        'Brasilia is the capital of Brazil.',
        'Rio de Janeiro was the capital of Brazil until 1960 and remains a major cultural and touristic center.',
        'Sao Paulo is the largest city in Brazil by population and a major economic hub.'
    ],
    topN: 2
);

$response = $client->rerank($request);

foreach ($response->results as $result) {
    echo "Index: {$result->index}, Relevance Score: {$result->relevanceScore}\n";
}
```

### Text-to-Speech (Audio Synthesis)

```php
use MichaelFrank\OpenRouter\Requests\AudioSpeechRequest;

$request = new AudioSpeechRequest(
    model: 'openai/tts-1',
    input: 'The Iguaçu Falls roar with the power of millions of liters of water, creating one of the most breathtaking and unforgettable landscapes on the planet.',
    voice: 'alloy',
    responseFormat: 'mp3'
);

$response = $client->speech($request);

// Save the audio stream contents directly to a file
$response->saveToFile(__DIR__ . '/output.mp3');
```

### Speech-to-Text (Transcriptions)

```php
use MichaelFrank\OpenRouter\Requests\AudioTranscriptionRequest;

$request = AudioTranscriptionRequest::fromFile(
    path: __DIR__ . '/audio_file.mp3',
    model: 'hexgrad/kokoro-82m'
);

$response = $client->transcriptions($request);
echo $response->text;
```

### Image Generation

```php
use MichaelFrank\OpenRouter\Requests\ImageGenerationRequest;
use MichaelFrank\OpenRouter\Requests\ImageGenerationProviderPreferences;
use MichaelFrank\OpenRouter\Requests\ImageResolution;
use MichaelFrank\OpenRouter\Enums\ImageOutputFormat;
use MichaelFrank\OpenRouter\Enums\ImageBackground;

$request = new ImageGenerationRequest(
    model: 'krea/krea-2-medium-turbo',
    prompt: 'A sleek retro-futuristic hovercar parked on a neon-lit street in Tokyo, cyberpunk style, hyper-detailed',
    aspectRatio: '16:9',
    outputFormat: ImageOutputFormat::Png,
    resolution: new ImageResolution('512x512'), // Supports constants (e.g. ImageResolution::TWO_K) or custom strings (e.g. '1K', '512x512')
    background: ImageBackground::Auto,
    provider: new ImageGenerationProviderPreferences(
        allowFallbacks: false,
        only: ['google-ai-studio']
    )
);

// Standard image generation
$response = $client->images($request);

foreach ($response->data as $item) {
    // $item->b64Json is base64 encoded image bytes string
    $imageBytes = base64_decode($item->b64Json);
    file_put_contents(__DIR__ . '/hovercar.png', $imageBytes);
}

// Streaming image generation (SSE events)
$streamRequest = $request->withStream(true);
$chunks = $client->streamImages($streamRequest);

foreach ($chunks as $chunk) {
    // Each chunk contains one of: ImageGenPartialImageEvent, ImageGenTextChunkEvent, ImageGenCompletedEvent
    $event = $chunk->data;
    if ($event->getType() === 'image_generation.completed') {
        echo "Image generation complete!\n";
    }
}
```

### Client-Side Tool Calling (Fictional Weather Tool)

```php
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\Messages\AssistantMessage;
use MichaelFrank\OpenRouter\Requests\Messages\AssistantMessageToolCall;
use MichaelFrank\OpenRouter\Requests\Messages\ToolMessage;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\Tools\ToolDefinition;

// Define the tool schema
$weatherTool = new ToolDefinition(
    name: 'get_current_weather',
    description: 'Get the current weather for a specified location',
    parameters: [
        'type' => 'object',
        'properties' => [
            'location' => [
                'type' => 'string',
                'description' => 'The city to search for'
            ],
            'unit' => [
                'type' => 'string',
                'enum' => ['celsius', 'fahrenheit']
            ]
        ],
        'required' => ['location']
    ]
);

$request = new CompletionRequest(
    model: '~deepseek/deepseek-v4-flash-latest',
    messages: [new UserMessage('What is the weather like in Florianópolis?')],
    options: new CompletionOptions(tools: [$weatherTool])
);

$response = $client->completions($request);
$choice = $response->getFirstChoice();

if ($choice !== null && $choice->message->hasToolCalls()) {
    foreach ($choice->message->toolCalls as $toolCall) {
        if ($toolCall->function->name === 'get_current_weather') {
            $arguments = $toolCall->function->parseArguments();
            $city = $arguments['location'];

            // Execute local tool logic
            $weatherResult = "22°C, Sunny"; // Simulated result

            // 2. Resume conversation by presenting the tool output
            $assistantToolCall = new AssistantMessageToolCall(
                id: $toolCall->id,
                type: 'function',
                function: [
                    'name' => $toolCall->function->name,
                    'arguments' => $toolCall->function->arguments
                ]
            );

            $followUpRequest = new CompletionRequest(
                model: '~openai/gpt-mini-latest',
                messages: [
                    new UserMessage('What is the weather like in Florianópolis?'),
                    new AssistantMessage(toolCalls: [$assistantToolCall]),
                    new ToolMessage(content: $weatherResult, toolCallId: $toolCall->id)
                ]
            );

            $finalResponse = $client->completions($followUpRequest);
            echo $finalResponse->getFirstChoice()->message->content;
        }
    }
}
```

### Accessing Response Metadata & Rate Limits

```php
$response = $client->completions($request);

$metadata = $response->metadata;
echo "Request ID: " . $metadata->requestId . "\n";

// Access token consumption and cost from the response usage DTO
if ($response->usage !== null) {
    echo "Prompt Tokens: " . $response->usage->promptTokens . "\n";
    echo "Completion Tokens: " . $response->usage->completionTokens . "\n";
    echo "Request Cost: $" . ($response->usage->cost ?? '0.000000') . "\n";
}

$rateLimit = $metadata->rateLimit;
echo "Limit: " . $rateLimit->limit . "\n";
echo "Remaining: " . $rateLimit->remaining . "\n";

if ($rateLimit->resetAt !== null) {
    echo "Resets at: " . $rateLimit->resetAt->format(\DateTimeInterface::ATOM) . "\n";
    echo "Seconds remaining: " . $rateLimit->getRetryAfterSeconds() . "\n";
}
```

> [!NOTE]
> Response metadata (like `rateLimit` and `requestId`) is extracted automatically by the SDK from the HTTP response headers (`X-RateLimit-*` and `X-Generation-Id`). Because of this, `$metadata->requestId` duplicates the main `$response->id` (which is returned in the JSON body payload). The SDK captures both for consistency across all endpoint responses.


### Checking Credit Balance & Generation Stats

```php
// Check user credit details
$credits = $client->credits();
echo "Credits used: " . $credits->creditsUsed . "\n";
echo "Credits remaining: " . ($credits->creditsRemaining ?? 'Unknown') . "\n";

// Get stats for a completed generation by its ID
$response = $client->generation(id: 'some-id');
$stats = $response->data[0] ?? null;

if ($stats !== null) {
    echo "Model: " . $stats->model . "\n";
    echo "Provider: " . ($stats->provider ?? 'Unknown') . "\n";
    echo "Price: $" . $stats->price . "\n";
    echo "Standard Prompt Tokens: " . $stats->tokensPrompt . "\n";
    echo "Standard Completion Tokens: " . $stats->tokensCompletion . "\n";
    echo "Native Prompt Tokens: " . $stats->nativeTokensPrompt . "\n";
    echo "Native Completion Tokens: " . $stats->nativeTokensCompletion . "\n";
}
```

### Image Generation Models & Endpoints Discovery

You can discover available image models and their per-endpoint details (supported parameters, billing lines, passthrough capabilities):

```php
// List all available image generation models
$modelsResponse = $client->imageModels();

foreach ($modelsResponse->data as $model) {
    echo "Model ID: " . $model->id . "\n";
    echo "Display Name: " . $model->name . "\n";
    echo "Description: " . $model->description . "\n";
    echo "Input Modalities: " . implode(', ', $model->architecture->inputModalities) . "\n";
    echo "Output Modalities: " . implode(', ', $model->architecture->outputModalities) . "\n";
    
    // Check supported parameters (resolution, seed, output_compression, etc.)
    foreach ($model->supportedParameters as $param => $capability) {
        echo " - Parameter: {$param} (Type: {$capability->type})\n";
        if ($capability->type === 'enum' && $capability->values !== null) {
            echo "   Allowed values: " . implode(', ', $capability->values) . "\n";
        } elseif ($capability->type === 'range') {
            echo "   Numeric range: {$capability->min} to {$capability->max}\n";
        }
    }
}

// Retrieve detailed per-endpoint capabilities & pricing for a specific model
$endpointsResponse = $client->imageModelEndpoints(
    author: 'bytedance-seed',
    slug: 'seedream-4.5'
);

echo "Model: " . $endpointsResponse->id . "\n";
foreach ($endpointsResponse->endpoints as $endpoint) {
    echo "Provider: " . $endpoint->providerName . " ({$endpoint->providerSlug})\n";
    echo "Supports streaming: " . ($endpoint->supportsStreaming ? 'Yes' : 'No') . "\n";
    
    // Detailed pricing entries per dimension
    foreach ($endpoint->pricing as $price) {
        echo " - Pricing: {$price->billable} cost: \${$price->costUsd} per {$price->unit}\n";
    }
}
```

### Batch Processing (Async Inference)

The Batch API lets you submit many inference requests together and retrieve the results asynchronously with a 24-hour completion window, typically at a 50% pricing discount.

#### Submit a Batch

```php
use MichaelFrank\OpenRouter\Requests\Batches\BatchCreateRequest;
use MichaelFrank\OpenRouter\Requests\Batches\BatchEndpoint;
use MichaelFrank\OpenRouter\Requests\Batches\BatchItem;
use MichaelFrank\OpenRouter\Requests\Batches\BatchProviderRouting;

$batchRequest = new BatchCreateRequest(
    endpoint: BatchEndpoint::fromString(BatchEndpoint::CHAT_COMPLETIONS),
    model: 'openai/gpt-4o',
    requests: [
        new BatchItem(
            customId: 'req-0001',
            body: [
                'messages' => [
                    ['role' => 'user', 'content' => 'Summarize OpenRouter in one sentence.']
                ]
            ]
        ),
        new BatchItem(
            customId: 'req-0002',
            body: [
                'messages' => [
                    ['role' => 'user', 'content' => 'What is the capital of Brazil?']
                ]
            ]
        )
    ],
    provider: new BatchProviderRouting(['google-vertex']) // Optional: pin provider
);

$batch = $client->submitBatch($batchRequest);
echo "Batch ID: " . $batch->id . "\n";
echo "Status: " . $batch->status->value . "\n"; // validating
```

#### Poll for Batch Status & Inline Results

```php
$batch = $client->batch('batch_123');

echo "Current Status: " . $batch->status->value . "\n";
if ($batch->requestCounts !== null) {
    echo "Total: " . $batch->requestCounts->total . ", Completed: " . $batch->requestCounts->completed . "\n";
}

if ($batch->status === \MichaelFrank\OpenRouter\Enums\BatchStatus::Completed && $batch->results !== null) {
    foreach ($batch->results as $resultItem) {
        echo "Custom ID: " . $resultItem->customId . "\n";
        if ($resultItem->response !== null) {
            echo "Status Code: " . $resultItem->response->statusCode . "\n";
            $message = $resultItem->response->body['choices'][0]['message']['content'] ?? '';
            echo "Output: " . $message . "\n";
        } elseif ($resultItem->error !== null) {
            echo "Error: " . ($resultItem->error['message'] ?? 'Failed') . "\n";
        }
    }
}
```

#### List Batches in Workspace

```php
use MichaelFrank\OpenRouter\Enums\BatchStatus;
use MichaelFrank\OpenRouter\Requests\Batches\BatchListQuery;

$query = new BatchListQuery(
    limit: 20,
    status: [BatchStatus::Completed, BatchStatus::Failed]
);

$listResponse = $client->batches($query);

foreach ($listResponse->data as $batch) {
    echo "Batch ID: {$batch->id} (Status: {$batch->status->value})\n";
}

if ($listResponse->hasMore && $listResponse->lastId !== null) {
    $nextPage = $client->batches(new BatchListQuery(after: $listResponse->lastId));
}
```

#### Delete a Completed/Terminal Batch

```php
$deletion = $client->deleteBatch('batch_123');
echo "Batch " . $deletion->id . " OpenRouter status: " . $deletion->deletion->openrouter . "\n";
if ($deletion->deletion->upstream !== null) {
    echo "Upstream (" . $deletion->deletion->upstream->provider . "): " . $deletion->deletion->upstream->status . "\n";
}
```

---

## Error Handling

All custom exceptions thrown by the SDK implement the `MichaelFrank\OpenRouter\Exceptions\OpenRouterException` interface. You can catch specific exceptions to handle different failure modes:

| Exception | Description | Helper Methods |
|---|---|---|
| `ValidationException` | Thrown if client inputs or request configurations fail validation. | None |
| `ConfigurationException` | Thrown for configuration issues (e.g. non-HTTPS URI in production). | None |
| `NetworkException` | Thrown when a PSR-18 network/communication error occurs. | `getPrevious()` (returns underlying PSR-18 client exception) |
| `ApiRequestException` | Thrown when the OpenRouter server returns an HTTP status code `>= 400`. | `getStatusCode()`, `getResponseBody()`, `getMetadata()` |
| `ApiResponseException` | Thrown when the response payload is malformed or contains an in-body error. | `getResponseBody()`, `getMetadata()` |

### Handling Errors & Extracting Metadata Example:

```php
use MichaelFrank\OpenRouter\Exceptions\OpenRouterException;
use MichaelFrank\OpenRouter\Exceptions\ApiRequestException;
use MichaelFrank\OpenRouter\Exceptions\NetworkException;

try {
    $response = $client->completions($request);
} catch (ApiRequestException $e) {
    // Inspect HTTP status code (e.g., 429, 401, 500)
    echo "API Error Status: " . $e->getStatusCode() . "\n";
    echo "Error Details: " . $e->getMessage() . "\n";
    echo "Raw Response Body: " . $e->getResponseBody() . "\n";

    // Extract rate limits or generation headers if present
    if ($e->getMetadata() !== null) {
        $rateLimit = $e->getMetadata()->rateLimit;
        echo "Remaining requests: " . $rateLimit->remaining . "\n";
        if ($rateLimit->resetAt !== null) {
            echo "Retry after: " . $rateLimit->getRetryAfterSeconds() . " seconds\n";
        }
    }
} catch (NetworkException $e) {
    // Handle transient network issues
    echo "Network communication failure: " . $e->getMessage() . "\n";
} catch (OpenRouterException $e) {
    // Fallback for general SDK errors (validation, config, etc.)
    echo "SDK Exception: " . $e->getMessage() . "\n";
}
```

---

## Running Quality Pipeline Locally

```bash
composer check
```

Or individual checks:

```bash
composer cs      # Code style validator (PSR-12)
composer stan    # Static analysis (PHPStan Level 9)
composer psalm   # Strict type checker (Psalm Level 1)
composer test    # PHPUnit test runner
```
