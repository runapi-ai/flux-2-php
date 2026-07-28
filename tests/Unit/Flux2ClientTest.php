<?php

declare(strict_types=1);

namespace RunApi\Flux2\Tests\Unit;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RunApi\Core\ClientOptions;
use RunApi\Core\Errors\ValidationException;
use RunApi\Core\Tests\Fixtures\QueueHttpClient;
use RunApi\Flux2\Flux2Client;
use RunApi\Flux2\Models\CompletedImageTaskResponse;
use RunApi\Flux2\Resources\RemixImage;
use RunApi\Flux2\Resources\TextToImage;
use RunApi\Flux2\Types;

final class Flux2ClientTest extends TestCase
{
    public function testExposesTypedResources(): void
    {
        $client = new Flux2Client(new ClientOptions(apiKey: 'k', httpClient: new QueueHttpClient([]), maxRetries: 0));

        self::assertInstanceOf(TextToImage::class, $client->textToImage);
        self::assertInstanceOf(RemixImage::class, $client->remixImage);
    }

    public function testCreatePostsCompactedBodyToCorrectPath(): void
    {
        $transport = new QueueHttpClient([
            new Response(200, [], '{"id":"task_1"}'),
        ]);
        $client = new Flux2Client(new ClientOptions(apiKey: 'k', httpClient: $transport, maxRetries: 0));

        $task = $client->textToImage->create([
            'model' => 'flux-2-flex-text-to-image',
            'prompt' => 'A product render',
            'callback_url' => '',
            'seed' => null,
        ]);

        $body = json_decode((string) $transport->requests[0]->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('task_1', $task->id);
        self::assertSame('/api/v1/flux_2/text_to_image', $transport->requests[0]->getUri()->getPath());
        self::assertSame('flux-2-flex-text-to-image', $body['model']);
        self::assertArrayNotHasKey('callback_url', $body);
        self::assertArrayNotHasKey('seed', $body);
    }

    public function testRunReturnsTypedCompletedResponseAndPreservesUnknownFields(): void
    {
        $transport = new QueueHttpClient([
            new Response(200, [], '{"id":"task_1"}'),
            new Response(200, [], '{"id":"task_1","status":"completed","images":[{"url":"https://file.runapi.ai/result"}],"extra_field":"kept"}'),
        ]);
        $client = new Flux2Client(new ClientOptions(apiKey: 'k', httpClient: $transport, maxRetries: 0));

        $result = $client->textToImage->run([
            'model' => 'flux-2-flex-text-to-image',
            'prompt' => 'A product render',
        ]);

        self::assertInstanceOf(CompletedImageTaskResponse::class, $result);
        self::assertSame('https://file.runapi.ai/result', $result->images[0]->url);
        self::assertSame('kept', $result->toArray()['extra_field']);
        self::assertSame('/api/v1/flux_2/text_to_image/task_1', $transport->requests[1]->getUri()->getPath());
    }

    public function testCompletedResponseRequiresResultFiles(): void
    {
        $transport = new QueueHttpClient([
            new Response(200, [], '{"id":"task_1"}'),
            new Response(200, [], '{"id":"task_1","status":"completed"}'),
        ]);
        $client = new Flux2Client(new ClientOptions(apiKey: 'k', httpClient: $transport, maxRetries: 0));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('images is required');

        $client->textToImage->run([
            'model' => 'flux-2-flex-text-to-image',
            'prompt' => 'A product render',
        ]);
    }

    public function testRejectsInvalidContractEnum(): void
    {
        $client = new Flux2Client(new ClientOptions(apiKey: 'k', httpClient: new QueueHttpClient([]), maxRetries: 0));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('aspect_ratio must be one of the allowed values');

        $client->textToImage->create([
        'model' => 'flux-2-flex-text-to-image',
        'prompt' => 'A product render',
        'aspect_ratio' => 'not-valid',
        ]);
    }

    public function testSecondaryResourceUsesItsOwnPath(): void
    {
        $transport = new QueueHttpClient([
            new Response(200, [], '{"id":"task_2"}'),
        ]);
        $client = new Flux2Client(new ClientOptions(apiKey: 'k', httpClient: $transport, maxRetries: 0));

        $client->remixImage->create([
            'model' => 'flux-2-flex-remix-image',
            'prompt' => 'A product render',
            'source_image_urls' => ['https://cdn.runapi.ai/public/samples/image.jpg'],
        ]);

        self::assertSame('/api/v1/flux_2/remix_image', $transport->requests[0]->getUri()->getPath());
    }

    public function testMaxModelsAreExposedAndUseTheConstrainedContract(): void
    {
        $transport = new QueueHttpClient([
            new Response(200, [], '{"id":"task_max"}'),
        ]);
        $client = new Flux2Client(new ClientOptions(apiKey: 'k', httpClient: $transport, maxRetries: 0));

        $client->textToImage->create([
            'model' => 'flux-2-max-text-to-image',
            'prompt' => 'A precise studio product photograph',
            'aspect_ratio' => '4:3',
            'output_resolution' => '1k',
            'output_count' => 1,
        ]);

        $body = json_decode((string) $transport->requests[0]->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertContains('flux-2-max-text-to-image', Types::TEXT_TO_IMAGE_MODELS);
        self::assertContains('flux-2-max-remix-image', Types::REMIX_IMAGE_MODELS);
        self::assertSame('flux-2-max-text-to-image', $body['model']);
        self::assertSame(1, $body['output_count']);
    }
}
