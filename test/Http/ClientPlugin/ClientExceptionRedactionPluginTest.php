<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\Http\ClientPlugin;

use DeutschePost\Sdk\InternetmarkeProducts\Http\ClientPlugin\ClientExceptionRedactionPlugin;
use DeutschePost\Sdk\InternetmarkeProducts\Test\TestCase\ExceptionChainAssertions;
use Http\Client\Common\PluginClient;
use Http\Client\Exception as HttpClientException;
use Http\Client\Exception\NetworkException;
use Http\Client\Exception\TransferException;
use Http\Message\RequestMatcher\RequestMatcher;
use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

class ClientExceptionRedactionPluginTest extends TestCase
{
    use ExceptionChainAssertions;

    private const string API_KEY = 'dummy-api-key-0815';

    private Psr17Factory $factory;

    protected function setUp(): void
    {
        $this->factory = new Psr17Factory();
    }

    private function sendWithApiKey(MockClient $mockClient): void
    {
        $client = new PluginClient($mockClient, [new ClientExceptionRedactionPlugin()]);
        $client->sendRequest(
            $this->factory->createRequest('GET', 'https://api.example.com/')->withHeader('dhl-api-key', self::API_KEY)
        );
    }

    #[Test]
    public function passesResponseThrough(): void
    {
        $response = $this->factory->createResponse(200);
        $mockClient = new MockClient();
        $mockClient->addResponse($response);

        $client = new PluginClient($mockClient, [new ClientExceptionRedactionPlugin()]);

        self::assertSame($response, $client->sendRequest($this->factory->createRequest('GET', 'https://api.example.com/')));
    }

    #[Test]
    public function rethrowsNetworkExceptionWithoutApiKey(): void
    {
        $mockClient = new MockClient();
        $mockClient->on(new RequestMatcher(), static function (RequestInterface $request): never {
            throw new NetworkException('Connection refused', $request);
        });

        try {
            $this->sendWithApiKey($mockClient);
            self::fail('Expected NetworkExceptionInterface');
        } catch (NetworkExceptionInterface $e) {
            self::assertInstanceOf(HttpClientException::class, $e);
            self::assertSame('Connection refused', $e->getMessage());
            self::assertExceptionChainDoesNotExpose(self::API_KEY, $e);
        }
    }

    /**
     * PluginClient passes only HTTPlug exceptions through the plugin chain,
     * so a copy of an HTTPlug exception must stay one.
     */
    #[Test]
    public function rethrowsWrappingHttplugExceptionAsHttplugException(): void
    {
        $mockClient = new MockClient();
        $mockClient->on(new RequestMatcher(), static function (RequestInterface $request): never {
            throw new TransferException('Transfer failed', 3, new NetworkException('Connection refused', $request));
        });

        try {
            $this->sendWithApiKey($mockClient);
            self::fail('Expected HTTPlug exception');
        } catch (HttpClientException $e) {
            self::assertSame('Transfer failed', $e->getMessage());
            self::assertSame(3, $e->getCode());
            self::assertInstanceOf(NetworkExceptionInterface::class, $e->getPrevious());
            self::assertExceptionChainDoesNotExpose(self::API_KEY, $e);
        }
    }
}
