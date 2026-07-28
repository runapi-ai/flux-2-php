<?php

declare(strict_types=1);

namespace RunApi\Flux2;

/**
 * Constants for model slugs supported by the Flux 2 PHP SDK.
 */
final class Types
{
    /** @var list<string> */
    public const TEXT_TO_IMAGE_MODELS = ['flux-2-flex-text-to-image', 'flux-2-max-text-to-image', 'flux-2-pro-text-to-image'];

    /** @var list<string> */
    public const REMIX_IMAGE_MODELS = ['flux-2-flex-remix-image', 'flux-2-max-remix-image', 'flux-2-pro-remix-image'];

    private function __construct()
    {
    }
}
