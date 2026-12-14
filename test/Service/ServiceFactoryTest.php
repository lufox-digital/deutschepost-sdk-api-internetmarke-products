<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\Service;

use DeutschePost\Sdk\InternetmarkeProducts\Api\ProductServiceInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Api\ServiceFactoryInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Service\ServiceFactory;
use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class ServiceFactoryTest extends TestCase
{
    #[Test]
    public function createsProductService(): void
    {
        $factory = new ServiceFactory('dummy-api-key', new NullLogger(), new MockClient(), new Psr17Factory());

        self::assertInstanceOf(ServiceFactoryInterface::class, $factory);
        self::assertInstanceOf(ProductServiceInterface::class, $factory->createProductService());
    }

    #[Test]
    public function constructsWithoutLogger(): void
    {
        $factory = new ServiceFactory('dummy-api-key', client: new MockClient(), requestFactory: new Psr17Factory());

        self::assertInstanceOf(ProductServiceInterface::class, $factory->createProductService());
    }

    #[Test]
    public function usesGivenBaseUrl(): void
    {
        $psr17 = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse($psr17->createResponse(200)->withBody($psr17->createStream('{"salesProducts":[]}')));

        $factory = new ServiceFactory('dummy-api-key', client: $mockClient, baseUrl: 'https://sandbox.example.com/v1');
        $factory->createProductService()->getProductVersions();

        self::assertSame(
            'https://sandbox.example.com/v1/products/versions?profile=IM-PARTNER',
            (string) $mockClient->getLastRequest()->getUri(),
        );
    }

    /**
     * Credentials passed to the constructor must not show up in stack traces,
     * e.g. when HTTP client discovery fails inside the constructor.
     */
    #[Test]
    public function credentialParametersAreSensitive(): void
    {
        $constructor = new \ReflectionMethod(ServiceFactory::class, '__construct');
        $sensitive = [];
        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->getAttributes(\SensitiveParameter::class) !== []) {
                $sensitive[] = $parameter->getName();
            }
        }

        self::assertSame(['apiKey'], $sensitive);
    }
}
