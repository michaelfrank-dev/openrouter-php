<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Integration;

use GuzzleHttp\Psr7\Response;
use Http\Discovery\Psr17FactoryDiscovery;
use MichaelFrank\OpenRouter\Client\OpenRouter;
use MichaelFrank\OpenRouter\Enums\BatchStatus;
use MichaelFrank\OpenRouter\Enums\DecisionAnswerType;
use MichaelFrank\OpenRouter\Exceptions\ApiRequestException;
use MichaelFrank\OpenRouter\Exceptions\ApiResponseException;
use MichaelFrank\OpenRouter\Requests\Anthropic\AnthropicMessageRequest;
use MichaelFrank\OpenRouter\Requests\AudioSpeechRequest;
use MichaelFrank\OpenRouter\Requests\AudioTranscriptionRequest;
use MichaelFrank\OpenRouter\Requests\Batches\BatchCreateRequest;
use MichaelFrank\OpenRouter\Requests\Batches\BatchEndpoint;
use MichaelFrank\OpenRouter\Requests\Batches\BatchItem;
use MichaelFrank\OpenRouter\Requests\Batches\BatchListQuery;
use MichaelFrank\OpenRouter\Requests\Batches\BatchProviderRouting;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionQuestion;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionsRequest;
use MichaelFrank\OpenRouter\Requests\EmbeddingRequest;
use MichaelFrank\OpenRouter\Requests\Messages\SystemMessage;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\ImageGenerationRequest;
use MichaelFrank\OpenRouter\Requests\ModelListQuery;
use MichaelFrank\OpenRouter\Requests\RerankRequest;
use MichaelFrank\OpenRouter\Requests\Responses\ResponsesRequest;
use MichaelFrank\OpenRouter\Requests\ServiceTier;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

/**
 * Class SdkIntegrationTest
 *
 * Verifies that the client coordinates properly with requests, options,
 * HTTP requests, response DTO factories, and custom exceptions.
 *
 * @package MichaelFrank\OpenRouter\Tests\Integration
 */
final class SdkIntegrationTest extends TestCase
{
    private ClientInterface $clientMock;
    private RequestFactoryInterface $requestFactory;
    private StreamFactoryInterface $streamFactory;
    private UriFactoryInterface $uriFactory;

    protected function setUp(): void
    {
        $this->clientMock = $this->createMock(ClientInterface::class);
        $this->requestFactory = Psr17FactoryDiscovery::findRequestFactory();
        $this->streamFactory = Psr17FactoryDiscovery::findStreamFactory();
        $this->uriFactory = Psr17FactoryDiscovery::findUriFactory();
    }

    private function getClient(): OpenRouter
    {
        return new OpenRouter(
            $this->clientMock,
            $this->requestFactory,
            $this->streamFactory,
            $this->uriFactory,
            'sk-or-test-key',
            testMode: true
        );
    }

    public function testChatCompletionIntegration(): void
    {
        $payload = [
            'id' => 'gen-112233',
            'model' => 'meta-llama/llama-3-8b-instruct',
            'object' => 'chat.completion',
            'created' => 1719010000,
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Llama Response'
                    ],
                    'finish_reason' => 'stop'
                ]
            ],
            'usage' => [
                'prompt_tokens' => 15,
                'completion_tokens' => 25,
                'total_tokens' => 40
            ]
        ];

        $headers = [
            'x-ratelimit-limit' => '100',
            'x-ratelimit-remaining' => '99',
            'x-ratelimit-reset' => '10'
        ];

        $response = new Response(200, $headers, json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $request = new CompletionRequest(
            model: 'meta-llama/llama-3-8b-instruct',
            messages: [
                new SystemMessage('System prompt'),
                new UserMessage('Hello')
            ],
            options: new CompletionOptions(temperature: 0.8)
        );

        $chatResponse = $client->completions($request);

        $this->assertEquals('gen-112233', $chatResponse->id);
        $this->assertEquals('meta-llama/llama-3-8b-instruct', $chatResponse->model);
        $this->assertCount(1, $chatResponse->choices);
        $this->assertEquals('Llama Response', $chatResponse->choices[0]->message->content);
        $this->assertNotNull($chatResponse->usage);
        $this->assertEquals(40, $chatResponse->usage->totalTokens);

        // Check metadata & rate limits parsing
        $rateLimit = $chatResponse->metadata->rateLimit;
        $this->assertEquals(100, $rateLimit->limit);
        $this->assertEquals(99, $rateLimit->remaining);
    }

    public function testEmbeddingsIntegration(): void
    {
        $payload = [
            'model' => 'text-embedding-3-small',
            'object' => 'list',
            'data' => [
                [
                    'object' => 'embedding',
                    'index' => 0,
                    'embedding' => [0.1, 0.2, 0.3]
                ]
            ]
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $request = new EmbeddingRequest(
            model: 'text-embedding-3-small',
            input: ['testing text']
        );

        $embedResponse = $client->embeddings($request);

        $this->assertEquals('text-embedding-3-small', $embedResponse->model);
        $this->assertCount(1, $embedResponse->data);
        $this->assertEquals([0.1, 0.2, 0.3], $embedResponse->data[0]->embedding);
    }

    public function testRerankIntegration(): void
    {
        $payload = [
            'id' => 'rerank-123',
            'model' => 'cohere/rerank-english-v3.0',
            'results' => [
                [
                    'index' => 1,
                    'relevance_score' => 0.95
                ]
            ],
            'usage' => [
                'total_tokens' => 12
            ]
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $request = new RerankRequest(
            model: 'cohere/rerank-english-v3.0',
            query: 'Which is better?',
            documents: ['Doc A', 'Doc B']
        );

        $rerankResponse = $client->rerank($request);

        $this->assertEquals('rerank-123', $rerankResponse->id);
        $this->assertEquals('cohere/rerank-english-v3.0', $rerankResponse->model);
        $this->assertCount(1, $rerankResponse->results);
        $this->assertEquals(0.95, $rerankResponse->results[0]->relevanceScore);
        $this->assertNotNull($rerankResponse->usage);
        $this->assertEquals(12, $rerankResponse->usage->totalTokens);
    }

    public function testAudioSpeechIntegration(): void
    {
        $speechContent = 'synthesized audio content';
        $response = new Response(200, ['content-type' => 'audio/mpeg'], $speechContent);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $request = new AudioSpeechRequest(
            model: 'openai/tts-1',
            input: 'Test speech output',
            voice: 'alloy'
        );

        $speechResponse = $client->speech($request);

        $this->assertEquals($speechContent, $speechResponse->getContents());
    }

    public function testAudioTranscriptionIntegration(): void
    {
        $payload = [
            'text' => 'Transcribed speech text',
            'duration' => 1.5,
            'task' => 'transcribe',
            'language' => 'english'
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $tempFile = tempnam(sys_get_temp_dir(), 'test_audio');
        $this->assertNotFalse($tempFile);
        file_put_contents($tempFile, 'dummy audio data');

        try {
            $request = AudioTranscriptionRequest::fromFile(
                path: $tempFile,
                model: 'openai/whisper-1'
            );

            $transcribeResponse = $client->transcriptions($request);

            $this->assertEquals('Transcribed speech text', $transcribeResponse->text);
        } finally {
            unlink($tempFile);
        }
    }

    public function testModelsListIntegration(): void
    {
        $payload = [
            'data' => [
                [
                    'id' => 'openai/gpt-4o',
                    'name' => 'GPT-4o',
                    'description' => 'Latest GPT-4 model',
                    'pricing' => [
                        'prompt' => '0.000005',
                        'completion' => '0.000015'
                    ]
                ]
            ]
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $query = new ModelListQuery();
        $modelsResponse = $client->models($query);

        $this->assertCount(1, $modelsResponse->data);
        $this->assertEquals('openai/gpt-4o', $modelsResponse->data[0]->id);
        $this->assertEquals('GPT-4o', $modelsResponse->data[0]->name);
        $this->assertNotNull($modelsResponse->data[0]->pricing);
        $this->assertEquals(0.000005, $modelsResponse->data[0]->pricing->prompt);
    }

    public function testCreditsIntegration(): void
    {
        $payload = [
            'data' => [
                'total_credits' => 100.5,
                'total_usage' => 25.75
            ]
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $creditsResponse = $client->credits();

        $this->assertEquals(100.5, $creditsResponse->creditsPurchased);
        $this->assertEquals(25.75, $creditsResponse->creditsUsed);
        $this->assertEquals(74.75, $creditsResponse->creditsRemaining);
    }

    public function testImageGenerationIntegration(): void
    {
        $payload = [
            'created' => 1748372400,
            'data' => [
                [
                    'b64_json' => 'encoded_bytes'
                ]
            ],
            'usage' => [
                'prompt_tokens' => 0,
                'completion_tokens' => 10,
                'total_tokens' => 10,
                'cost' => 0.01
            ]
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $request = new ImageGenerationRequest(
            model: 'bytedance-seed/seedream-4.5',
            prompt: 'panda astronaut'
        );

        $imgResponse = $client->images($request);

        $this->assertEquals(1748372400, $imgResponse->created);
        $this->assertCount(1, $imgResponse->data);
        $this->assertEquals('encoded_bytes', $imgResponse->data[0]->b64Json);
        $this->assertNotNull($imgResponse->usage);
        $this->assertEquals(10, $imgResponse->usage->totalTokens);
    }

    public function testImageGenerationStreamingIntegration(): void
    {
        $event1 = [
            'data' => [
                'type' => 'image_generation.partial_image',
                'b64_json' => 'partial_bytes',
                'partial_image_index' => 0
            ]
        ];
        $event2 = [
            'data' => [
                'type' => 'image_generation.completed',
                'b64_json' => 'completed_bytes',
                'created' => 1748372400
            ]
        ];

        $streamContent = "data: " . json_encode($event1) . "\n\n" .
                         "data: " . json_encode($event2) . "\n\n" .
                         "data: [DONE]\n";

        $response = new Response(200, [], \GuzzleHttp\Psr7\Utils::streamFor($streamContent));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        $request = new ImageGenerationRequest(
            model: 'bytedance-seed/seedream-4.5',
            prompt: 'panda astronaut'
        );

        $generator = $client->streamImages($request);
        $results = iterator_to_array($generator);

        $this->assertCount(2, $results);
        $this->assertInstanceOf(\MichaelFrank\OpenRouter\Responses\Streaming\ImageGenPartialImageEvent::class, $results[0]->data);
        $this->assertEquals('partial_bytes', $results[0]->data->b64Json);
        $this->assertInstanceOf(\MichaelFrank\OpenRouter\Responses\Streaming\ImageGenCompletedEvent::class, $results[1]->data);
        $this->assertEquals('completed_bytes', $results[1]->data->b64Json);
    }

    public function testImageModelsListIntegration(): void
    {
        $payload = [
            'data' => [
                [
                    'id' => 'bytedance-seed/seedream-4.5',
                    'name' => 'Seedream 4.5',
                    'description' => 'A text-to-image model.',
                    'created' => 1692901234,
                    'architecture' => [
                        'input_modalities' => ['text'],
                        'output_modalities' => ['image']
                    ],
                    'supported_parameters' => [
                        'resolution' => [
                            'type' => 'enum',
                            'values' => ['1K', '2K']
                        ]
                    ],
                    'supports_streaming' => false,
                    'endpoints' => '/api/v1/images/models/bytedance-seed/seedream-4.5/endpoints'
                ]
            ]
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();
        $listResponse = $client->imageModels();

        $this->assertCount(1, $listResponse->data);
        $this->assertEquals('bytedance-seed/seedream-4.5', $listResponse->data[0]->id);
    }

    public function testImageModelEndpointsIntegration(): void
    {
        $payload = [
            'id' => 'bytedance-seed/seedream-4.5',
            'endpoints' => [
                [
                    'allowed_passthrough_parameters' => [],
                    'pricing' => [
                        [
                            'billable' => 'output_image',
                            'cost_usd' => 0.05,
                            'unit' => 'image'
                        ]
                    ],
                    'provider_name' => 'Bytedance',
                    'provider_slug' => 'bytedance',
                    'provider_tag' => null,
                    'supported_parameters' => [],
                    'supports_streaming' => false
                ]
            ]
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();
        $endpointsResponse = $client->imageModelEndpoints('bytedance-seed', 'seedream-4.5');

        $this->assertEquals('bytedance-seed/seedream-4.5', $endpointsResponse->id);
        $this->assertCount(1, $endpointsResponse->endpoints);
        $this->assertEquals('Bytedance', $endpointsResponse->endpoints[0]->providerName);
    }

    public function testImageModelEndpointsValidationThrowsOnEmptyAuthor(): void
    {
        $this->expectException(\MichaelFrank\OpenRouter\Exceptions\ValidationException::class);
        $this->expectExceptionMessage('Model author cannot be empty.');

        $client = $this->getClient();
        $client->imageModelEndpoints('', 'slug');
    }

    public function testImageModelEndpointsValidationThrowsOnEmptySlug(): void
    {
        $this->expectException(\MichaelFrank\OpenRouter\Exceptions\ValidationException::class);
        $this->expectExceptionMessage('Model slug cannot be empty.');

        $client = $this->getClient();
        $client->imageModelEndpoints('author', '');
    }

    public function testSubmitBatchIntegration(): void
    {
        $payload = [
            'id' => 'batch_submit_123',
            'object' => 'batch',
            'endpoint' => '/v1/chat/completions',
            'model' => 'openai/gpt-4o',
            'completion_window' => '24h',
            'status' => 'validating',
            'created_at' => 1782097200,
            'finalized_at' => null,
            'request_counts' => [
                'total' => 1,
                'completed' => 0,
                'failed' => 0,
            ],
            'usage' => null,
            'results' => null,
            'error' => null,
        ];

        $headers = [
            'x-ratelimit-limit' => '500',
            'x-ratelimit-remaining' => '499',
        ];

        $response = new Response(202, $headers, json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('https://openrouter.ai/api/v1/batches', (string) $request->getUri());
                $body = json_decode((string) $request->getBody(), true);
                $this->assertIsArray($body);
                $this->assertSame('/v1/chat/completions', $body['endpoint']);
                $this->assertSame('openai/gpt-4o', $body['model']);
                $this->assertSame(['only' => ['google-vertex']], $body['provider']);
                $reqs = $body['requests'];
                $this->assertIsArray($reqs);
                $this->assertCount(1, $reqs);
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $batchRequest = new BatchCreateRequest(
            endpoint: BatchEndpoint::fromString(BatchEndpoint::CHAT_COMPLETIONS),
            model: 'openai/gpt-4o',
            requests: [
                new BatchItem('req-1', ['messages' => [['role' => 'user', 'content' => 'Hello']]])
            ],
            provider: new BatchProviderRouting(['google-vertex'])
        );

        $result = $client->submitBatch($batchRequest);

        $this->assertSame('batch_submit_123', $result->id);
        $this->assertSame(BatchStatus::Validating, $result->status);
        $this->assertSame(500, $result->metadata->rateLimit->limit);
    }

    public function testListBatchesIntegration(): void
    {
        $payload = [
            'object' => 'list',
            'data' => [
                [
                    'id' => 'batch_9f2c1e',
                    'object' => 'batch',
                    'endpoint' => '/v1/chat/completions',
                    'model' => 'openai/gpt-4o',
                    'completion_window' => '24h',
                    'status' => 'completed',
                    'created_at' => 1787836000,
                    'finalized_at' => 1787837000,
                    'request_counts' => ['total' => 100, 'completed' => 100, 'failed' => 0],
                    'usage' => ['prompt_tokens' => 51200, 'completion_tokens' => 20480, 'total_tokens' => 71680],
                    'results' => null,
                    'error' => null,
                ],
            ],
            'first_id' => 'batch_9f2c1e',
            'last_id' => 'batch_9f2c1e',
            'has_more' => false,
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('GET', $request->getMethod());
                $this->assertStringContainsString('limit=2', (string) $request->getUri());
                $this->assertStringContainsString('status=completed', (string) $request->getUri());
                $this->assertStringContainsString('status=failed', (string) $request->getUri());
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $query = new BatchListQuery(limit: 2, status: [BatchStatus::Completed, BatchStatus::Failed]);
        $result = $client->batches($query);

        $this->assertSame('list', $result->object);
        $this->assertCount(1, $result->data);
        $this->assertSame('batch_9f2c1e', $result->data[0]->id);
        $this->assertSame(BatchStatus::Completed, $result->data[0]->status);
    }

    public function testGetBatchIntegration(): void
    {
        $payload = [
            'id' => 'batch_xyz',
            'object' => 'batch',
            'endpoint' => '/v1/chat/completions',
            'model' => 'openai/gpt-4o',
            'completion_window' => '24h',
            'status' => 'completed',
            'created_at' => 1782097200,
            'finalized_at' => 1782100800,
            'request_counts' => ['total' => 1, 'completed' => 1, 'failed' => 0],
            'usage' => [
                'prompt_tokens' => 20,
                'completion_tokens' => 40,
                'total_tokens' => 60,
                'cost' => 0.000225,
                'is_byok' => false,
            ],
            'results' => [
                [
                    'id' => 'batch_req_123',
                    'custom_id' => 'req-0001',
                    'response' => [
                        'status_code' => 200,
                        'request_id' => 'request_123',
                        'body' => [
                            'id' => 'gen-batch-123',
                            'object' => 'chat.completion',
                            'choices' => [
                                [
                                    'index' => 0,
                                    'message' => [
                                        'role' => 'assistant',
                                        'content' => 'Hello there!',
                                    ],
                                    'finish_reason' => 'stop',
                                ],
                            ],
                        ],
                    ],
                    'error' => null,
                ],
            ],
            'error' => null,
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('GET', $request->getMethod());
                $this->assertSame('https://openrouter.ai/api/v1/batches/batch_xyz', (string) $request->getUri());
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $batch = $client->batch('batch_xyz');

        $this->assertSame('batch_xyz', $batch->id);
        $this->assertSame(BatchStatus::Completed, $batch->status);
        $this->assertNotNull($batch->results);
        $responseObj = $batch->results[0]->response;
        $this->assertNotNull($responseObj);
        $choices = $responseObj->body['choices'] ?? null;
        $this->assertIsArray($choices);
        $firstChoice = $choices[0] ?? null;
        $this->assertIsArray($firstChoice);
        $msg = $firstChoice['message'] ?? null;
        $this->assertIsArray($msg);
        $this->assertSame('Hello there!', $msg['content']);
    }

    public function testGetBatchValidationThrowsOnEmptyId(): void
    {
        $this->expectException(\MichaelFrank\OpenRouter\Exceptions\ValidationException::class);
        $this->expectExceptionMessage('Batch ID cannot be empty.');

        $client = $this->getClient();
        $client->batch('   ');
    }

    public function testDeleteBatchIntegration(): void
    {
        $payload = [
            'id' => 'batch_123',
            'object' => 'batch',
            'deletion' => [
                'openrouter' => 'deleted',
                'upstream' => [
                    'provider' => 'Anthropic',
                    'status' => 'deleted',
                ],
            ],
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('DELETE', $request->getMethod());
                $this->assertSame('https://openrouter.ai/api/v1/batches/batch_123', (string) $request->getUri());
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $res = $client->deleteBatch('batch_123');

        $this->assertSame('batch_123', $res->id);
        $this->assertSame('deleted', $res->deletion->openrouter);
        $upstream = $res->deletion->upstream;
        $this->assertNotNull($upstream);
        $this->assertSame('Anthropic', $upstream->provider);
        $this->assertSame('deleted', $upstream->status);
    }

    public function testDeleteBatchValidationThrowsOnEmptyId(): void
    {
        $this->expectException(\MichaelFrank\OpenRouter\Exceptions\ValidationException::class);
        $this->expectExceptionMessage('Batch ID cannot be empty.');

        $client = $this->getClient();
        $client->deleteBatch('');
    }

    public function testChatCompletionWithServiceTierIntegration(): void
    {
        $payload = [
            'id' => 'gen-tier-001',
            'model' => 'openai/gpt-5-mini',
            'object' => 'chat.completion',
            'created' => 1765000010,
            'service_tier' => 'flex',
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Flex tier response',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => 12,
                'completion_tokens' => 4,
                'total_tokens' => 16,
            ],
        ];

        $response = new Response(200, ['X-Generation-Id' => 'gen-tier-001'], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('https://openrouter.ai/api/v1/chat/completions', (string) $request->getUri());
                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertSame('flex', $decoded['service_tier'] ?? null);
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = new CompletionRequest(
            model: 'openai/gpt-5-mini',
            messages: [new UserMessage('Hello')],
            options: (new CompletionOptions())->withServiceTier(ServiceTier::FLEX)
        );

        $chatResponse = $client->completions($request);

        $this->assertSame('flex', $chatResponse->serviceTier);
        $this->assertSame('gen-tier-001', $chatResponse->metadata->requestId);
    }

    public function testStreamCompletionsWithServiceTierIntegration(): void
    {
        $chunk1 = json_encode([
            'id' => 'gen-stream-tier-1',
            'choices' => [['index' => 0, 'delta' => ['content' => 'Fast ']]],
        ], JSON_THROW_ON_ERROR);
        $chunk2 = json_encode([
            'id' => 'gen-stream-tier-1',
            'service_tier' => 'priority',
            'choices' => [['index' => 0, 'delta' => ['content' => 'reply'], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 2, 'total_tokens' => 7],
        ], JSON_THROW_ON_ERROR);

        $sseBody = "data: {$chunk1}\n\ndata: {$chunk2}\n\ndata: [DONE]\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $sseBody);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertTrue($decoded['stream'] ?? false);
                $this->assertSame('fast', $decoded['service_tier'] ?? null);
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = new CompletionRequest(
            model: 'openai/gpt-5-mini',
            messages: [new UserMessage('Hi')],
            options: new CompletionOptions(serviceTier: ServiceTier::FAST)
        );

        $chunks = iterator_to_array($client->streamCompletions($request));

        $this->assertCount(2, $chunks);
        $this->assertNull($chunks[0]->serviceTier);
        $this->assertSame('priority', $chunks[1]->serviceTier);
        $this->assertNotNull($chunks[1]->usage);
        $this->assertSame(7, $chunks[1]->usage->totalTokens);
    }

    public function testDisallowedServiceTier403MapsToApiRequestException(): void
    {
        $errorBody = json_encode([
            'error' => [
                'code' => 403,
                'message' => 'Service tier "ultrafast" is not allowed by workspace policy.',
            ],
        ], JSON_THROW_ON_ERROR);

        $response = new Response(403, ['X-Generation-Id' => 'gen-err-403'], $errorBody);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();
        $request = new CompletionRequest(
            model: 'openai/gpt-6-astra',
            messages: [new UserMessage('Hi')],
            options: new CompletionOptions(serviceTier: ServiceTier::ULTRAFAST)
        );

        try {
            $client->completions($request);
            $this->fail('Expected ApiRequestException was not thrown.');
        } catch (ApiRequestException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertSame($errorBody, $e->getResponseBody());
            $this->assertSame('gen-err-403', $e->getMetadata()?->requestId);
        }
    }

    public function testBatchItemSerializesCompletionRequestServiceTier(): void
    {
        $batchRequest = new BatchCreateRequest(
            endpoint: new BatchEndpoint(BatchEndpoint::CHAT_COMPLETIONS),
            model: 'openai/gpt-5-mini',
            requests: [
                new BatchItem(
                    customId: 'req-tier-1',
                    body: new CompletionRequest(
                        model: 'openai/gpt-5-mini',
                        messages: [new UserMessage('Batch flex')],
                        options: (new CompletionOptions())->withServiceTier(ServiceTier::FLEX)
                    )
                ),
            ]
        );

        $payload = $batchRequest->toArray();
        $requests = $payload['requests'] ?? [];
        $this->assertIsArray($requests);
        $firstItem = $requests[0] ?? null;
        $this->assertIsArray($firstItem);
        $itemBody = $firstItem['body'] ?? null;
        $this->assertIsArray($itemBody);
        $this->assertSame('flex', $itemBody['service_tier'] ?? null);
    }

    public function testModelEndpointsIntegration(): void
    {
        $payload = [
            'data' => [
                'id' => 'openai/gpt-6.2-sol',
                'name' => 'OpenAI: GPT-6.2 Sol',
                'endpoints' => [
                    [
                        'name' => 'OpenAI | openai/gpt-6.2-sol',
                        'provider_name' => 'OpenAI',
                        'tag' => 'openai/fast',
                        'service_tier' => 'priority',
                        'context_length' => 1050000,
                        'pricing' => [
                            'prompt' => '0.000004',
                            'completion' => '0.00002',
                        ],
                        'supported_parameters' => ['tools', 'reasoning'],
                    ],
                ],
            ],
        ];

        $response = new Response(200, ['X-Generation-Id' => 'req-ep-int'], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('GET', $request->getMethod());
                $this->assertSame(
                    'https://openrouter.ai/api/v1/models/openai/gpt-6.2-sol/endpoints',
                    (string) $request->getUri()
                );
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $endpointsResponse = $client->modelEndpoints('openai', 'gpt-6.2-sol');

        $this->assertSame('openai/gpt-6.2-sol', $endpointsResponse->id);
        $this->assertSame('req-ep-int', $endpointsResponse->metadata->requestId);
        $this->assertCount(1, $endpointsResponse->endpoints);
        $this->assertSame('priority', $endpointsResponse->endpoints[0]->serviceTier);
        $this->assertSame('openai/fast', $endpointsResponse->endpoints[0]->tag);
    }

    public function testModelEndpointsValidationThrowsOnEmptyAuthor(): void
    {
        $this->expectException(\MichaelFrank\OpenRouter\Exceptions\ValidationException::class);
        $this->expectExceptionMessage('Model author cannot be empty.');

        $client = $this->getClient();
        $client->modelEndpoints('   ', 'gpt-6.2-sol');
    }

    public function testModelEndpointsValidationThrowsOnEmptySlug(): void
    {
        $this->expectException(\MichaelFrank\OpenRouter\Exceptions\ValidationException::class);
        $this->expectExceptionMessage('Model slug cannot be empty.');

        $client = $this->getClient();
        $client->modelEndpoints('openai', '');
    }

    public function testModelEndpoints404MapsToApiRequestException(): void
    {
        $errorBody = json_encode([
            'error' => ['code' => 404, 'message' => 'Model not found'],
        ], JSON_THROW_ON_ERROR);

        $response = new Response(404, [], $errorBody);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();

        try {
            $client->modelEndpoints('openai', 'non-existent-model');
            $this->fail('Expected ApiRequestException was not thrown.');
        } catch (ApiRequestException $e) {
            $this->assertSame(404, $e->getStatusCode());
            $this->assertSame($errorBody, $e->getResponseBody());
        }
    }

    public function testCompletionsWithFromModelsFallbackIntegration(): void
    {
        $payload = [
            'id' => 'gen-fallback-1',
            'object' => 'chat.completion',
            'created' => 1700000100,
            'model' => 'gryphe/mythomax-l2-13b',
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Fallback answer',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => 12,
                'completion_tokens' => 4,
                'total_tokens' => 16,
            ],
        ];

        $response = new Response(200, ['X-Generation-Id' => 'gen-fallback-1'], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('https://openrouter.ai/api/v1/chat/completions', (string) $request->getUri());
                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertArrayNotHasKey('model', $decoded);
                $this->assertSame(
                    ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
                    $decoded['models'] ?? null
                );
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = CompletionRequest::fromModels(
            models: ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
            messages: [new UserMessage('What is the meaning of life?')]
        );

        $chatResponse = $client->completions($request);

        $this->assertSame('gryphe/mythomax-l2-13b', $chatResponse->model);
        $this->assertSame('Fallback answer', $chatResponse->getFirstChoice()?->message->content);
    }

    public function testCompletionsWithPrimaryModelAndFallbackModelsIntegration(): void
    {
        $payload = [
            'id' => 'gen-fallback-2',
            'object' => 'chat.completion',
            'created' => 1700000101,
            'model' => '~anthropic/claude-sonnet-latest',
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Secondary model answer',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
        ];

        $response = new Response(200, [], json_encode($payload, JSON_THROW_ON_ERROR));

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertSame('~openai/gpt-sol-latest', $decoded['model'] ?? null);
                $this->assertSame(
                    ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
                    $decoded['models'] ?? null
                );
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = (new CompletionRequest(
            model: '~openai/gpt-sol-latest',
            messages: [new UserMessage('Hi')]
        ))->withFallbackModels(['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b']);

        $chatResponse = $client->completions($request);

        $this->assertSame('~anthropic/claude-sonnet-latest', $chatResponse->model);
    }

    public function testStreamCompletionsPreservesFallbackModelsIntegration(): void
    {
        $chunk1 = json_encode([
            'id' => 'gen-stream-fb-1',
            'model' => 'gryphe/mythomax-l2-13b',
            'choices' => [['index' => 0, 'delta' => ['content' => 'Hello']]],
        ], JSON_THROW_ON_ERROR);
        $chunk2 = json_encode([
            'id' => 'gen-stream-fb-1',
            'model' => 'gryphe/mythomax-l2-13b',
            'choices' => [['index' => 0, 'delta' => ['content' => ' world'], 'finish_reason' => 'stop']],
        ], JSON_THROW_ON_ERROR);

        $sseBody = "data: {$chunk1}\n\ndata: {$chunk2}\n\ndata: [DONE]\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $sseBody);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertTrue($decoded['stream'] ?? false);
                $this->assertSame('~openai/gpt-sol-latest', $decoded['model'] ?? null);
                $this->assertSame(['gryphe/mythomax-l2-13b'], $decoded['models'] ?? null);
                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = (new CompletionRequest(
            model: '~openai/gpt-sol-latest',
            messages: [new UserMessage('Hi')]
        ))->withFallbackModels(['gryphe/mythomax-l2-13b']);

        $chunks = iterator_to_array($client->streamCompletions($request));

        $this->assertCount(2, $chunks);
        $this->assertSame('gryphe/mythomax-l2-13b', $chunks[0]->model);
        $this->assertSame('gryphe/mythomax-l2-13b', $chunks[1]->model);
    }

    public function testResponsesWithFallbackModelsIntegration(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../Fixtures/responses_full.json');
        $this->assertIsString($fixture);

        $headers = [
            'x-ratelimit-limit' => '200',
            'x-ratelimit-remaining' => '195',
            'x-ratelimit-reset' => '30',
        ];
        $response = new Response(200, $headers, $fixture);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('/api/v1/responses', $request->getUri()->getPath());
                $this->assertSame('Bearer sk-or-test-key', $request->getHeaderLine('Authorization'));
                $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));

                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertSame('~openai/gpt-sol-latest', $decoded['model'] ?? null);
                $this->assertSame(['anthropic/claude-sonnet-4'], $decoded['models'] ?? null);
                $this->assertSame('What is the weather in Recife?', $decoded['input'] ?? null);
                $this->assertArrayNotHasKey('stream', $decoded);

                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = (new ResponsesRequest(
            model: '~openai/gpt-sol-latest',
            input: 'What is the weather in Recife?',
        ))->withFallbackModels(['anthropic/claude-sonnet-4']);

        $responsesResponse = $client->responses($request);

        $this->assertSame('resp_full_002', $responsesResponse->id);
        $this->assertSame('anthropic/claude-sonnet-4', $responsesResponse->model);
        $this->assertSame('The weather in Recife is sunny.', $responsesResponse->getOutputText());
        $this->assertSame(200, $responsesResponse->metadata->rateLimit->limit);
        $this->assertSame(195, $responsesResponse->metadata->rateLimit->remaining);
    }

    public function testStreamResponsesForcesStreamFlagAndYieldsEventsIntegration(): void
    {
        $sse = file_get_contents(__DIR__ . '/../Fixtures/responses_stream.sse');
        $this->assertIsString($sse);

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $sse);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('/api/v1/responses', $request->getUri()->getPath());

                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertTrue($decoded['stream'] ?? false);
                $this->assertSame(['openai/gpt-4o-mini', 'anthropic/claude-haiku-4'], $decoded['models'] ?? null);

                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = ResponsesRequest::fromModels(
            models: ['openai/gpt-4o-mini', 'anthropic/claude-haiku-4'],
            input: 'Say hello world!',
            stream: false,
        );

        $events = iterator_to_array($client->streamResponses($request));

        $this->assertCount(5, $events);
        $this->assertSame('response.created', $events[0]->type);
        $this->assertSame('Hello', $events[1]->delta);
        $this->assertSame(' world!', $events[2]->delta);
        $this->assertSame('response.completed', $events[4]->type);
        $this->assertSame('Hello world!', $events[4]->response?->getOutputText());
    }

    public function testResponsesHttpErrorMapsToApiRequestExceptionIntegration(): void
    {
        $errorBody = json_encode([
            'error' => [
                'message' => 'Invalid request payload',
                'code' => 400,
            ],
        ], JSON_THROW_ON_ERROR);

        $response = new Response(400, ['x-generation-id' => 'req-err-400'], $errorBody);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();
        $request = new ResponsesRequest(
            model: 'openai/gpt-4o-mini',
            input: 'Hello',
        );

        try {
            $client->responses($request);
            $this->fail('Expected ApiRequestException was not thrown.');
        } catch (ApiRequestException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame($errorBody, $e->getResponseBody());
            $metadata = $e->getMetadata();
            $this->assertNotNull($metadata);
            $this->assertSame('req-err-400', $metadata->requestId);
        }
    }

    public function testAnthropicMessagesWithFallbacksIntegration(): void
    {
        $fixture = file_get_contents(__DIR__ . '/../Fixtures/anthropic_message_full.json');
        $this->assertIsString($fixture);

        $headers = [
            'x-generation-id' => 'gen-anth-200',
            'x-ratelimit-limit' => '150',
            'x-ratelimit-remaining' => '149',
        ];
        $response = new Response(200, $headers, $fixture);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('/api/v1/messages', $request->getUri()->getPath());
                $this->assertSame('Bearer sk-or-test-key', $request->getHeaderLine('Authorization'));
                $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
                $this->assertSame('2023-06-01', $request->getHeaderLine('anthropic-version'));

                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertSame('anthropic/claude-opus-4', $decoded['model'] ?? null);
                $this->assertSame(512, $decoded['max_tokens'] ?? null);
                $this->assertSame([
                    ['model' => 'anthropic/claude-sonnet-4'],
                    ['model' => 'anthropic/claude-haiku-4.5'],
                ], $decoded['fallbacks'] ?? null);
                $this->assertArrayNotHasKey('anthropic_version', $decoded);
                $this->assertArrayNotHasKey('stream', $decoded);

                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = (new AnthropicMessageRequest(
            model: 'anthropic/claude-opus-4',
            maxTokens: 512,
            messages: [new UserMessage('Check weather in Recife')],
        ))->withFallbacks(['anthropic/claude-sonnet-4', 'anthropic/claude-haiku-4.5']);

        $messageResponse = $client->messages($request);

        $this->assertSame('msg_full_002', $messageResponse->id);
        $this->assertSame('anthropic/claude-sonnet-4', $messageResponse->model);
        $this->assertSame('Checking Recife weather... It is sunny.', $messageResponse->getText());
        $this->assertSame('gen-anth-200', $messageResponse->metadata->requestId);
        $this->assertSame(150, $messageResponse->metadata->rateLimit->limit);
    }

    public function testStreamAnthropicMessagesForcesStreamAndYieldsEventsIntegration(): void
    {
        $sse = file_get_contents(__DIR__ . '/../Fixtures/anthropic_message_stream.sse');
        $this->assertIsString($sse);

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $sse);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('/api/v1/messages', $request->getUri()->getPath());
                $this->assertSame('2024-06-01', $request->getHeaderLine('anthropic-version'));

                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertTrue($decoded['stream'] ?? false);
                $this->assertSame('anthropic/claude-haiku-4.5', $decoded['model'] ?? null);
                $this->assertSame(['anthropic/claude-haiku-4.5'], $decoded['models'] ?? null);

                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = AnthropicMessageRequest::fromModels(
            models: ['anthropic/claude-haiku-4.5'],
            maxTokens: 64,
            messages: [new UserMessage('Diga oi')],
            anthropicVersion: '2024-06-01',
        );

        $events = iterator_to_array($client->streamMessages($request));

        $this->assertCount(12, $events);
        $this->assertSame('message_start', $events[0]->type);
        $this->assertSame('Oi', $events[5]->textDelta);
        $this->assertSame('!', $events[6]->textDelta);
        $this->assertSame('message_delta', $events[10]->type);
        $this->assertSame(7, $events[10]->usage?->outputTokens);
        $this->assertSame('message_stop', $events[11]->type);
    }

    public function testAnthropicMessagesHttpErrorMapsToApiRequestExceptionIntegration(): void
    {
        $errorBody = json_encode([
            'type' => 'error',
            'error' => [
                'type' => 'invalid_request_error',
                'message' => 'fallbacks cannot exceed 3 items',
            ],
        ], JSON_THROW_ON_ERROR);

        $response = new Response(400, ['x-generation-id' => 'gen-anth-err-400'], $errorBody);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();
        $request = new AnthropicMessageRequest(
            model: 'anthropic/claude-haiku-4.5',
            maxTokens: 16,
            messages: [new UserMessage('Hi')],
        );

        try {
            $client->messages($request);
            $this->fail('Expected ApiRequestException was not thrown.');
        } catch (ApiRequestException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame($errorBody, $e->getResponseBody());
            $metadata = $e->getMetadata();
            $this->assertNotNull($metadata);
            $this->assertSame('gen-anth-err-400', $metadata->requestId);
        }
    }

    public function testDecisionsIntegration(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/decisions_judgment_full.json');
        $this->assertIsString($json);

        $response = new Response(
            200,
            [
                'x-generation-id' => 'gen-dec-200',
                'x-ratelimit-limit' => '200',
                'x-ratelimit-remaining' => '199',
                'x-ratelimit-reset' => '30',
            ],
            $json
        );

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->with($this->callback(function (\Psr\Http\Message\RequestInterface $request): bool {
                $this->assertSame('POST', $request->getMethod());
                $this->assertSame('/api/v1/decisions', $request->getUri()->getPath());
                $this->assertSame('Bearer sk-or-test-key', $request->getHeaderLine('Authorization'));
                $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));

                $decoded = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertIsArray($decoded);
                $this->assertSame('typesafe/jev-1.14', $decoded['model'] ?? null);
                $this->assertSame('Customer ticket text', $decoded['state'] ?? null);
                $this->assertIsArray($decoded['questions'] ?? null);
                $this->assertArrayHasKey('is_churn_risk', $decoded['questions']);
                $this->assertArrayHasKey('department', $decoded['questions']);

                return true;
            }))
            ->willReturn($response);

        $client = $this->getClient();
        $request = new DecisionsRequest(
            model: 'typesafe/jev-1.14',
            questions: [
                'is_churn_risk' => DecisionQuestion::noul('Is customer churning?'),
                'department' => DecisionQuestion::choice(['billing' => 'Invoices', 'sales' => 'Contracts']),
            ],
            state: 'Customer ticket text',
        );

        $decisionsResponse = $client->decisions($request);

        $this->assertSame('gen-dec-1791209504-cXRBLHSCBmsjQX93jkWe', $decisionsResponse->id);
        $this->assertSame('TypeSafe', $decisionsResponse->provider);
        $this->assertSame(0.0412, $decisionsResponse->requireAnswer('is_churn_risk', DecisionAnswerType::Noul)->noul);
        $this->assertSame('billing', $decisionsResponse->requireAnswer('department', DecisionAnswerType::Choice)->choice);
        $this->assertSame('gen-dec-200', $decisionsResponse->metadata->requestId);
        $this->assertSame(200, $decisionsResponse->metadata->rateLimit->limit);
    }

    public function testDecisionsCapabilityErrorMapsToApiRequestExceptionIntegration(): void
    {
        $errorBody = file_get_contents(__DIR__ . '/../Fixtures/decisions_capability_error_400.json');
        $this->assertIsString($errorBody);

        $response = new Response(400, ['x-generation-id' => 'gen-dec-err-400'], $errorBody);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();
        $request = new DecisionsRequest(
            model: 'perplexity/pplx-decider-v1.3',
            questions: [
                'total' => DecisionQuestion::multiExtractNumber('Extract totals'),
            ],
            state: 'Totals: 10, 20',
        );

        try {
            $client->decisions($request);
            $this->fail('Expected ApiRequestException was not thrown.');
        } catch (ApiRequestException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame($errorBody, $e->getResponseBody());
            $this->assertSame('gen-dec-err-400', $e->getMetadata()?->requestId);
        }
    }

    public function testDecisionsInBodyErrorMapsToApiResponseExceptionIntegration(): void
    {
        $body = json_encode([
            'error' => [
                'code' => 502,
                'message' => 'Upstream decision provider timed out',
            ],
        ], JSON_THROW_ON_ERROR);

        $response = new Response(200, ['x-generation-id' => 'gen-dec-err-200'], $body);

        /** @var \PHPUnit\Framework\MockObject\MockObject&ClientInterface $mock */
        $mock = $this->clientMock;
        $mock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($response);

        $client = $this->getClient();
        $request = new DecisionsRequest(
            model: 'liquid/d1.2',
            questions: ['ok' => DecisionQuestion::noul('Valid?')],
            state: 'Some state',
        );

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Upstream decision provider timed out');
        $client->decisions($request);
    }
}
