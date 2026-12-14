<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Service;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\SalesProductInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Api\ProductServiceInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\ServiceExceptionFactory;
use DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\ProductVersionsResponse;
use DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\SalesProductType;
use DeutschePost\Sdk\InternetmarkeProducts\Model\SalesProductMapper;
use DeutschePost\Sdk\InternetmarkeProducts\Serializer\JsonSerializer;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Retrieves postal products.
 *
 * @internal
 */
readonly class ProductService implements ProductServiceInterface
{
    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requestFactory,
        private JsonSerializer $serializer,
        private SalesProductMapper $mapper,
        private string $baseUrl,
        private LoggerInterface $logger,
    ) {
    }

    public function getProductVersions(string $profile = 'IM-PARTNER'): array
    {
        try {
            $query = http_build_query(['profile' => $profile], '', '&', PHP_QUERY_RFC3986);
            $request = $this->requestFactory->createRequest('GET', $this->baseUrl . '/products/versions?' . $query);
            $response = $this->client->sendRequest($request);

            $productVersions = $this->serializer->decode((string) $response->getBody(), ProductVersionsResponse::class);
            if (!$productVersions->hasSalesProducts()) {
                throw new \UnexpectedValueException('The response contains no salesProducts list.');
            }

            return $this->mapProducts($productVersions->getSalesProducts());
        } catch (\Throwable $e) {
            throw ServiceExceptionFactory::create($e);
        }
    }

    /**
     * Map all products, skipping those with missing or invalid data.
     *
     * @param SalesProductType[] $products
     * @return SalesProductInterface[]
     */
    private function mapProducts(array $products): array
    {
        $salesProducts = [];

        foreach ($products as $product) {
            try {
                $salesProducts[] = $this->mapper->map($product);
            } catch (\UnexpectedValueException $e) {
                $version = $product->getVersion();
                $this->logger->warning(
                    sprintf(
                        'Sales product %s (version %s) skipped: %s',
                        $product->getProductId() ?? '?',
                        is_scalar($version) ? (string) $version : '?',
                        $e->getMessage(),
                    ),
                    ['productId' => $product->getProductId(), 'version' => $version],
                );
            }
        }

        return $salesProducts;
    }
}
