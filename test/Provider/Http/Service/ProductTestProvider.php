<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\Provider\Http\Service;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;

class ProductTestProvider
{
    private static function loadFixture(string $path): string
    {
        return file_get_contents(__DIR__ . '/../../_files/' . $path);
    }

    public static function getProductVersionsSuccess(): ResponseInterface
    {
        $factory = new Psr17Factory();

        return $factory->createResponse(200)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($factory->createStream(self::loadFixture('products/versionsSuccess.json')));
    }

    /**
     * Wrong API key: the API answers with a problem+json body.
     */
    public static function unauthorized(): ResponseInterface
    {
        $factory = new Psr17Factory();

        return $factory->createResponse(401)
            ->withHeader('Content-Type', 'application/problem+json')
            ->withBody($factory->createStream(self::loadFixture('error/unauthorized401.json')));
    }

    /**
     * Unknown profile: the API answers with an errors[] list.
     */
    public static function badRequest(): ResponseInterface
    {
        $factory = new Psr17Factory();

        return $factory->createResponse(400)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($factory->createStream(self::loadFixture('error/badRequest400.json')));
    }

    public static function serverError(): ResponseInterface
    {
        $factory = new Psr17Factory();

        return $factory->createResponse(500)
            ->withHeader('Content-Type', 'text/html')
            ->withBody($factory->createStream('<html>Internal Server Error</html>'));
    }
}
