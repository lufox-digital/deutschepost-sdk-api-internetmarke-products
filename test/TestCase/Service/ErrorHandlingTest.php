<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\TestCase\Service;

use DeutschePost\Sdk\InternetmarkeProducts\Exception\AuthenticationErrorHttpException;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\AuthenticationException;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\DetailedErrorHttpException;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\DetailedServiceException;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\ServiceException;
use DeutschePost\Sdk\InternetmarkeProducts\Service\ServiceFactory;
use DeutschePost\Sdk\InternetmarkeProducts\Test\Provider\Http\Service\ProductTestProvider;
use DeutschePost\Sdk\InternetmarkeProducts\Test\TestCase\ExceptionChainAssertions;
use Http\Client\Exception\NetworkException;
use Http\Message\RequestMatcher\RequestMatcher;
use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Log\Test\TestLogger;

/**
 * Integration tests for error handling through the full plugin chain,
 * using the raw error bodies of the production API.
 */
class ErrorHandlingTest extends TestCase
{
    use ExceptionChainAssertions;

    private const string API_KEY = 'dummy-api-key-0815';

    private function createFactory(MockClient $client, ?TestLogger $logger = null): ServiceFactory
    {
        return new ServiceFactory(self::API_KEY, $logger ?? new TestLogger(), $client);
    }

    #[Test]
    public function unauthorizedThrowsAuthenticationException(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::unauthorized());

        try {
            $this->createFactory($mockClient)->createProductService()->getProductVersions();
            self::fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            self::assertSame(401, $e->getCode());
            self::assertSame('Unauthorized: Unauthorized for given resource.', $e->getMessage());
        }
    }

    #[Test]
    public function badRequestThrowsDetailedServiceExceptionWithApiMessage(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::badRequest());

        try {
            $this->createFactory($mockClient)->createProductService()->getProductVersions('UNKNOWN');
            self::fail('Expected DetailedServiceException');
        } catch (DetailedServiceException $e) {
            self::assertNotInstanceOf(AuthenticationException::class, $e);
            self::assertSame(400, $e->getCode());
            self::assertSame('Client ID is unknown. (90029)', $e->getMessage());
        }
    }

    #[Test]
    public function serverErrorThrowsServiceException(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::serverError());

        $this->expectException(ServiceException::class);
        $this->expectExceptionCode(500);

        $this->createFactory($mockClient)->createProductService()->getProductVersions();
    }

    #[Test]
    public function transportErrorThrowsServiceException(): void
    {
        $mockClient = new MockClient();
        $mockClient->addException(new \RuntimeException('Connection refused'));

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage('Connection refused');

        $this->createFactory($mockClient)->createProductService()->getProductVersions();
    }

    #[Test]
    public function malformedResponseThrowsServiceException(): void
    {
        $factory = new Psr17Factory();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $factory->createResponse(200)
                ->withHeader('Content-Type', 'application/json')
                ->withBody($factory->createStream('<html>maintenance</html>')),
        );

        $this->expectException(ServiceException::class);

        $this->createFactory($mockClient)->createProductService()->getProductVersions();
    }

    #[Test]
    public function errorResponsesAreLoggedWithoutApiKey(): void
    {
        $logger = new TestLogger();
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::badRequest());

        try {
            $this->createFactory($mockClient, $logger)->createProductService()->getProductVersions();
        } catch (DetailedServiceException) {
            // expected
        }

        self::assertTrue(
            $logger->hasInfoThatContains('Client ID is unknown.')
            || $logger->hasErrorThatContains('Client ID is unknown.'),
            'Error response should be logged',
        );
        foreach ($logger->records as $record) {
            self::assertStringNotContainsString(self::API_KEY, (string) $record['message']);
            $exception = $record['context']['exception'] ?? null;
            if ($exception instanceof \Throwable) {
                self::assertExceptionChainDoesNotExpose(self::API_KEY, $exception);
            }
        }
    }

    #[Test]
    public function exceptionRequestDoesNotCarryApiKey(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::unauthorized());

        try {
            $this->createFactory($mockClient)->createProductService()->getProductVersions();
            self::fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            self::assertInstanceOf(AuthenticationErrorHttpException::class, $e);
            self::assertExceptionChainDoesNotExpose(self::API_KEY, $e);
        }
    }

    #[Test]
    public function transportErrorChainDoesNotCarryApiKey(): void
    {
        $mockClient = new MockClient();
        $mockClient->on(new RequestMatcher(), static function (RequestInterface $request): never {
            throw new NetworkException('Connection refused', $request);
        });

        try {
            $this->createFactory($mockClient)->createProductService()->getProductVersions();
            self::fail('Expected ServiceException');
        } catch (ServiceException $e) {
            self::assertSame('Connection refused', $e->getMessage());
            self::assertInstanceOf(NetworkExceptionInterface::class, $e->getPrevious());
            self::assertExceptionChainDoesNotExpose(self::API_KEY, $e);
        }
    }

    #[Test]
    public function transportErrorLogContextDoesNotCarryApiKey(): void
    {
        $logger = new TestLogger();
        $mockClient = new MockClient();
        $mockClient->on(new RequestMatcher(), static function (RequestInterface $request): never {
            throw new NetworkException('Connection refused', $request);
        });

        try {
            $this->createFactory($mockClient, $logger)->createProductService()->getProductVersions();
            self::fail('Expected ServiceException');
        } catch (ServiceException) {
            // expected
        }

        $loggedExceptions = array_filter(
            array_map(static fn (array $record): mixed => $record['context']['exception'] ?? null, $logger->records),
            static fn (mixed $exception): bool => $exception instanceof \Throwable,
        );
        self::assertNotEmpty($loggedExceptions, 'The transport error should be logged with its exception');
        foreach ($loggedExceptions as $exception) {
            self::assertInstanceOf(NetworkExceptionInterface::class, $exception);
            self::assertExceptionChainDoesNotExpose(self::API_KEY, $exception);
        }
    }
}
