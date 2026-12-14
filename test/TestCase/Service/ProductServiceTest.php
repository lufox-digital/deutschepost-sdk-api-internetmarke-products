<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\TestCase\Service;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\SalesProductInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Service\ServiceFactory;
use DeutschePost\Sdk\InternetmarkeProducts\Test\Provider\Http\Service\ProductTestProvider;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\Test\TestLogger;

/**
 * Integration test for ProductService through ServiceFactory with a
 * trimmed raw production response (5 product versions).
 */
class ProductServiceTest extends TestCase
{
    private const string API_KEY = 'dummy-api-key-0815';

    private string $defaultTimezone;

    protected function setUp(): void
    {
        // Run with a non-Berlin default timezone so naive date parsing fails.
        $this->defaultTimezone = date_default_timezone_get();
        date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->defaultTimezone);
    }

    private function createFactory(MockClient $client, ?TestLogger $logger = null): ServiceFactory
    {
        return new ServiceFactory(self::API_KEY, $logger ?? new TestLogger(), $client);
    }

    /**
     * @param SalesProductInterface[] $products
     */
    private function findVersion(array $products, string $id, int $version): SalesProductInterface
    {
        foreach ($products as $product) {
            if ($product->getId() === $id && $product->getVersion() === $version) {
                return $product;
            }
        }

        self::fail(sprintf('Product %s version %d not found', $id, $version));
    }

    #[Test]
    public function returnsEveryProductVersion(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $products = $this->createFactory($mockClient)->createProductService()->getProductVersions();

        self::assertCount(5, $products);
        self::assertContainsOnlyInstancesOf(SalesProductInterface::class, $products);
        self::assertSame(
            ['13132-10', '488-12', '14099-10', '14099-11', '488-13'],
            array_map(
                static fn (SalesProductInterface $p): string => $p->getId() . '-' . $p->getVersion(),
                $products,
            ),
        );
    }

    #[Test]
    public function mapsInternationalProduct(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $products = $this->createFactory($mockClient)->createProductService()->getProductVersions();
        $product = $this->findVersion($products, '13132', 10);

        self::assertSame('Brief Kilotarif international ohne USt + EINSCHREIBEN', $product->getName());
        self::assertSame('10162', $product->getPPLId());
        self::assertSame('international', $product->getDestination());
        self::assertSame(4.58, $product->getPrice()->getAmount());
        self::assertSame('EUR', $product->getPrice()->getUnit());
        self::assertSame(140.0, $product->getLength()->getMin());
        self::assertSame(600.0, $product->getLength()->getMax());
        self::assertSame('mm', $product->getLength()->getUnit());
        self::assertSame(90.0, $product->getWidth()->getMin());
        self::assertSame(600.0, $product->getWidth()->getMax());
        self::assertSame(0.0, $product->getHeight()->getMin());
        self::assertSame(600.0, $product->getHeight()->getMax());
        self::assertNotNull($product->getWeight());
        self::assertSame(0.0, $product->getWeight()->getMin());
        self::assertSame(2000.0, $product->getWeight()->getMax());
        self::assertSame('g', $product->getWeight()->getUnit());
    }

    #[Test]
    public function mapsValidityInBerlinTime(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $products = $this->createFactory($mockClient)->createProductService()->getProductVersions();
        $current = $this->findVersion($products, '14099', 10);

        self::assertSame('Europe/Berlin', $current->getValidFrom()->getTimezone()->getName());
        self::assertSame('2025-07-01T00:00:00+02:00', $current->getValidFrom()->format(DATE_ATOM));
        self::assertNotNull($current->getValidTo());
        self::assertSame('2026-12-31T23:59:59+01:00', $current->getValidTo()->format(DATE_ATOM));
        self::assertSame(58, $current->getPplVersionMin());
        self::assertSame(60, $current->getPplVersionMax());
    }

    #[Test]
    public function mapsFutureVersionWithoutEndDate(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $products = $this->createFactory($mockClient)->createProductService()->getProductVersions();
        $future = $this->findVersion($products, '14099', 11);

        self::assertSame(
            '2026-12-31T23:00:00+00:00',
            $future->getValidFrom()->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
        );
        self::assertNull($future->getValidTo());
        self::assertSame(3.1, $future->getPrice()->getAmount());
        self::assertSame(61, $future->getPplVersionMin());
        self::assertSame(61, $future->getPplVersionMax());
    }

    #[Test]
    public function mapsProductWithoutWeightLimit(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $products = $this->createFactory($mockClient)->createProductService()->getProductVersions();
        $product = $this->findVersion($products, '488', 12);

        self::assertSame('national', $product->getDestination());
        self::assertSame('1052', $product->getPPLId());
        self::assertNull($product->getWeight());
        self::assertSame('mm', $product->getLength()->getUnit());
    }

    #[Test]
    public function skipsInvalidProductWithWarningToFactoryLogger(): void
    {
        $data = json_decode(
            (string) ProductTestProvider::getProductVersionsSuccess()->getBody(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        // Index 2 is product 14099 version 10; give it an unparseable start date.
        $data['salesProducts'][2]['startDate'] = '01.07.2025';
        $response = ProductTestProvider::getProductVersionsSuccess();
        $response = $response->withBody((new \Nyholm\Psr7\Factory\Psr17Factory())->createStream(
            json_encode($data, JSON_THROW_ON_ERROR)
        ));

        $logger = new TestLogger();
        $mockClient = new MockClient();
        $mockClient->addResponse($response);

        $products = $this->createFactory($mockClient, $logger)->createProductService()->getProductVersions();

        self::assertCount(4, $products);
        self::assertCount(1, $logger->recordsByLevel['warning'] ?? []);
        self::assertTrue($logger->hasWarningThatContains('Sales product 14099 (version 10) skipped'));
        self::assertTrue($logger->hasWarningThatContains('startDate'));
    }

    #[Test]
    public function sendsGetRequestWithDefaultProfile(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $this->createFactory($mockClient)->createProductService()->getProductVersions();

        $requests = $mockClient->getRequests();
        self::assertCount(1, $requests);
        self::assertSame('GET', $requests[0]->getMethod());
        self::assertSame(
            'https://api-eu.dhl.com/post/de/information/products/v1/products/versions?profile=IM-PARTNER',
            (string) $requests[0]->getUri(),
        );
        self::assertSame(self::API_KEY, $requests[0]->getHeaderLine('dhl-api-key'));
        self::assertStringContainsString('application/json', $requests[0]->getHeaderLine('Accept'));
        self::assertStringContainsString('deutschepost-sdk-api-internetmarke-products', $requests[0]->getHeaderLine('User-Agent'));
    }

    #[Test]
    public function sendsGivenProfileUrlEncoded(): void
    {
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $this->createFactory($mockClient)->createProductService()->getProductVersions('MY PROFILE&x=1');

        self::assertSame(
            'profile=MY%20PROFILE%26x%3D1',
            $mockClient->getLastRequest()->getUri()->getQuery(),
        );
    }

    #[Test]
    public function communicationIsLoggedWithoutApiKey(): void
    {
        $logger = new TestLogger();
        $mockClient = new MockClient();
        $mockClient->addResponse(ProductTestProvider::getProductVersionsSuccess());

        $this->createFactory($mockClient, $logger)->createProductService()->getProductVersions();

        self::assertTrue($logger->hasInfoThatContains('/products/versions?profile=IM-PARTNER'));
        self::assertTrue($logger->hasInfoThatContains('PwsProducts'));
        self::assertNotEmpty($logger->records);
        foreach ($logger->records as $record) {
            self::assertStringNotContainsString(self::API_KEY, (string) $record['message']);
            self::assertStringNotContainsString(self::API_KEY, print_r($record['context'], true));
        }
    }
}
