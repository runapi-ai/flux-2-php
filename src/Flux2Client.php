<?php

declare(strict_types=1);

namespace RunApi\Flux2;

use RunApi\Core\BaseClient;
use RunApi\Core\ClientOptions;
use RunApi\Flux2\Resources\RemixImage;
use RunApi\Flux2\Resources\TextToImage;

/**
 * The Flux 2 image generation API client.
 *
 * Exposes typed model resources plus the universal files and account resources.
 */
final class Flux2Client extends BaseClient
{
    /**
     * Provides text-to-image operations.
     */
    public readonly TextToImage $textToImage;
    /**
     * Provides source-image remix operations.
     */
    public readonly RemixImage $remixImage;

    /**
     * Create a Flux 2 client with optional API key, base URL, and transport overrides.
     */
    public function __construct(ClientOptions $options = new ClientOptions())
    {
        parent::__construct($options);
        $this->textToImage = TextToImage::fromHttp($this->http);
        $this->remixImage = RemixImage::fromHttp($this->http);
    }
}
