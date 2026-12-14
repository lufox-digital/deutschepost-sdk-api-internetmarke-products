<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\Service;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\SalesProductInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\AuthenticationException;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\ServiceException;
use DeutschePost\Sdk\InternetmarkeProducts\Model\SalesProductMapper;
use DeutschePost\Sdk\InternetmarkeProducts\Serializer\JsonSerializer;
use DeutschePost\Sdk\InternetmarkeProducts\Service\ProductService;
use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\Test\TestLogger;

class ProductServiceTest extends TestCase
{
    private Psr17Factory $factory;

    protected function setUp(): void
    {
        $this->factory = new Psr17Factory();
    }

    private function createService(MockClient $client, ?TestLogger $logger = null): ProductService
    {
        return new ProductService(
            $client,
            $this->factory,
            new JsonSerializer(),
            new SalesProductMapper(),
            'https://api.example.com/v1',
            $logger ?? new TestLogger(),
        );
    }

    /**
     * The raw fixture (5 valid product versions) with one product version modified.
     *
     * @param \Closure(array<string, mixed>): array<string, mixed> $modify
     */
    private function fixtureWithModifiedProduct(int $index, \Closure $modify): string
    {
        $data = json_decode(
            (string) file_get_contents(__DIR__ . '/../Provider/_files/products/versionsSuccess.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $data['salesProducts'][$index] = $modify($data['salesProducts'][$index]);

        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    #[Test]
    public function requestsVersionsEndpointWithProfile(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $this->factory->createResponse(200)->withBody($this->factory->createStream('{"salesProducts":[]}'))
        );

        $this->createService($mockClient)->getProductVersions('IM-NR');

        $request = $mockClient->getLastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://api.example.com/v1/products/versions?profile=IM-NR', (string) $request->getUri());
    }

    #[Test]
    public function returnsEmptyListWithoutSalesProducts(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $this->factory->createResponse(200)->withBody($this->factory->createStream('{"salesProducts":[]}'))
        );

        self::assertSame([], $this->createService($mockClient)->getProductVersions());
    }

    #[Test]
    public function skipsInvalidProductAndLogsWarning(): void
    {
        // Index 1 is product 488 version 12; drop its PPL identifier.
        $body = $this->fixtureWithModifiedProduct(1, static function (array $product): array {
            $product['identifier'] = [];
            return $product;
        });
        $logger = new TestLogger();
        $mockClient = new MockClient();
        $mockClient->addResponse($this->factory->createResponse(200)->withBody($this->factory->createStream($body)));

        $products = $this->createService($mockClient, $logger)->getProductVersions();

        self::assertSame(
            ['13132-10', '14099-10', '14099-11', '488-13'],
            array_map(
                static fn (SalesProductInterface $p): string => $p->getId() . '-' . $p->getVersion(),
                $products,
            ),
        );
        self::assertCount(1, $logger->records);
        self::assertTrue($logger->hasWarningThatPasses(static function (array $record): bool {
            return $record['context']['productId'] === '488'
                && $record['context']['version'] === 12
                && str_contains((string) $record['message'], 'PPL identifier')
                && str_contains((string) $record['message'], '488')
                && str_contains((string) $record['message'], 'version 12');
        }));
    }

    #[Test]
    public function skipsProductWithoutIdOrVersion(): void
    {
        $body = $this->fixtureWithModifiedProduct(0, static function (array $product): array {
            unset($product['productid'], $product['version']);
            return $product;
        });
        $logger = new TestLogger();
        $mockClient = new MockClient();
        $mockClient->addResponse($this->factory->createResponse(200)->withBody($this->factory->createStream($body)));

        $products = $this->createService($mockClient, $logger)->getProductVersions();

        self::assertCount(4, $products);
        self::assertCount(1, $logger->records);
        self::assertTrue($logger->hasWarningThatPasses(static function (array $record): bool {
            return $record['context']['productId'] === null
                && $record['context']['version'] === null
                && str_contains((string) $record['message'], 'productid');
        }));
    }

    #[Test]
    public function skipsProductsWithNonNumericValuesAndLogsRawVersion(): void
    {
        $body = $this->fixtureWithModifiedProduct(0, static function (array $product): array {
            $product['version'] = 'abc';
            return $product;
        });
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $data['salesProducts'][1]['version'] = [12];
        $data['salesProducts'][2]['prices'][0]['grosspriceCommercial'] = 'n/a';
        $logger = new TestLogger();
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $this->factory->createResponse(200)->withBody(
                $this->factory->createStream(json_encode($data, JSON_THROW_ON_ERROR))
            )
        );

        $products = $this->createService($mockClient, $logger)->getProductVersions();

        self::assertSame(
            ['14099-11', '488-13'],
            array_map(
                static fn (SalesProductInterface $p): string => $p->getId() . '-' . $p->getVersion(),
                $products,
            ),
        );
        self::assertSame(
            [
                'Sales product 13132 (version abc) skipped: Sales product 13132 has no valid version.',
                'Sales product 488 (version ?) skipped: Sales product 488 has no valid version.',
                'Sales product 14099 (version 10) skipped: Sales product 14099 has no valid price.',
            ],
            array_column($logger->recordsByLevel['warning'] ?? [], 'message'),
        );
        self::assertSame([12], $logger->recordsByLevel['warning'][1]['context']['version']);
    }

    #[Test]
    public function throwsWhenSalesProductsListIsMissing(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(
            $this->factory->createResponse(200)->withBody($this->factory->createStream('{"type":"PwsProducts"}'))
        );

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage('salesProducts');

        $this->createService($mockClient)->getProductVersions();
    }

    #[Test]
    public function passesSdkExceptionsThrough(): void
    {
        $original = new AuthenticationException('Unauthorized', 401);
        $mockClient = new MockClient();
        $mockClient->addException($original);

        try {
            $this->createService($mockClient)->getProductVersions();
            self::fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            self::assertSame($original, $e);
        }
    }
}
