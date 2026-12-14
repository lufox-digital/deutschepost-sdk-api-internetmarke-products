<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType;

/**
 * One sales product version as delivered by the API. Only the fields the SDK
 * exposes are mapped; everything else in the payload is ignored.
 *
 * Numeric fields are kept raw (mixed): JsonMapper would cast a non-numeric
 * value to 0. SalesProductMapper checks their types.
 *
 * @internal
 */
class SalesProductType
{
    private ?string $productid = null;
    private mixed $version = null;
    private ?string $transport = null;
    private ?string $startDate = null;
    private ?string $endDate = null;
    private mixed $pplVersionMin = null;
    private mixed $pplVersionMax = null;

    /** @var \DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\IdentifierType[]|null */
    private ?array $identifier = null;

    /** @var \DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\PriceType[]|null */
    private ?array $prices = null;

    /** @var \DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\GroupedPropertyType[]|null */
    private ?array $groupedProperties = null;

    public function getProductId(): ?string
    {
        return $this->productid;
    }

    public function getVersion(): mixed
    {
        return $this->version;
    }

    public function getTransport(): ?string
    {
        return $this->transport;
    }

    public function getStartDate(): ?string
    {
        return $this->startDate;
    }

    public function getEndDate(): ?string
    {
        return $this->endDate;
    }

    public function getPplVersionMin(): mixed
    {
        return $this->pplVersionMin;
    }

    public function getPplVersionMax(): mixed
    {
        return $this->pplVersionMax;
    }

    /**
     * @return IdentifierType[]
     */
    public function getIdentifier(): array
    {
        return $this->identifier ?? [];
    }

    /**
     * @return PriceType[]
     */
    public function getPrices(): array
    {
        return $this->prices ?? [];
    }

    /**
     * @return GroupedPropertyType[]
     */
    public function getGroupedProperties(): array
    {
        return $this->groupedProperties ?? [];
    }
}
