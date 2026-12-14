<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Service;

use DeutschePost\Sdk\InternetmarkeProducts\Api\ProductServiceInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Api\ServiceFactoryInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Http\ClientPlugin\ClientExceptionRedactionPlugin;
use DeutschePost\Sdk\InternetmarkeProducts\Http\ClientPlugin\ErrorPlugin;
use DeutschePost\Sdk\InternetmarkeProducts\Http\RedactingHttpMessageFormatter;
use DeutschePost\Sdk\InternetmarkeProducts\Model\SalesProductMapper;
use DeutschePost\Sdk\InternetmarkeProducts\Serializer\JsonSerializer;
use Http\Client\Common\Plugin\AuthenticationPlugin;
use Http\Client\Common\Plugin\HeaderDefaultsPlugin;
use Http\Client\Common\Plugin\LoggerPlugin;
use Http\Client\Common\PluginClient;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Http\Message\Authentication\Header;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Primary SDK entry point. Assembles all infrastructure and provides
 * ready-to-use service instances.
 *
 * @api
 */
class ServiceFactory implements ServiceFactoryInterface
{
    private const string BASE_URL = 'https://api-eu.dhl.com/post/de/information/products/v1';

    private const string API_KEY_HEADER = 'dhl-api-key';

    private readonly ClientInterface $client;

    private readonly RequestFactoryInterface $requestFactory;

    public function __construct(
        #[\SensitiveParameter] private readonly string $apiKey,
        private readonly LoggerInterface $logger = new NullLogger(),
        ?ClientInterface $client = null,
        ?RequestFactoryInterface $requestFactory = null,
        private readonly string $baseUrl = self::BASE_URL,
    ) {
        $this->client = $client ?? Psr18ClientDiscovery::find();
        $this->requestFactory = $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory();
    }

    public function createProductService(): ProductServiceInterface
    {
        return new ProductService(
            $this->createClient(),
            $this->requestFactory,
            new JsonSerializer(),
            new SalesProductMapper(),
            $this->baseUrl,
            $this->logger,
        );
    }

    private function getUserAgent(): string
    {
        if (!class_exists('\\' . \Composer\InstalledVersions::class)) {
            return 'deutschepost-sdk-api-internetmarke-products';
        }

        try {
            $version = \Composer\InstalledVersions::getVersion('deutschepost/sdk-api-internetmarke-products');

            return 'deutschepost-sdk-api-internetmarke-products/' . $version;
        } catch (\OutOfBoundsException) {
            return 'deutschepost-sdk-api-internetmarke-products';
        }
    }

    private function createClient(): ClientInterface
    {
        return new PluginClient($this->client, [
            new HeaderDefaultsPlugin([
                'Accept' => 'application/json',
                'User-Agent' => $this->getUserAgent(),
            ]),
            new AuthenticationPlugin(new Header(self::API_KEY_HEADER, $this->apiKey)),
            new LoggerPlugin($this->logger, new RedactingHttpMessageFormatter()),
            new ErrorPlugin(),
            new ClientExceptionRedactionPlugin(),
        ]);
    }
}
