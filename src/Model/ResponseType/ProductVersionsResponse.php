<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType;

/**
 * Envelope of the product versions response: {"type", "date", "salesProducts": [...]}.
 *
 * @internal
 */
class ProductVersionsResponse
{
    /** @var \DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\SalesProductType[]|null */
    private ?array $salesProducts = null;

    public function hasSalesProducts(): bool
    {
        return $this->salesProducts !== null;
    }

    /**
     * @return SalesProductType[]
     */
    public function getSalesProducts(): array
    {
        return $this->salesProducts ?? [];
    }
}
