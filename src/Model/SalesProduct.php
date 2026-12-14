<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\SalesProductInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\ValueInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\ValueRangeInterface;

/**
 * @internal
 */
readonly class SalesProduct implements SalesProductInterface
{
    public function __construct(
        private string $id,
        private string $name,
        private int $version,
        private string $pplId,
        private string $destination,
        private ValueInterface $price,
        private ValueRangeInterface $length,
        private ValueRangeInterface $width,
        private ValueRangeInterface $height,
        private ?ValueRangeInterface $weight,
        private \DateTimeImmutable $validFrom,
        private ?\DateTimeImmutable $validTo,
        private int $pplVersionMin,
        private int $pplVersionMax,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getPPLId(): string
    {
        return $this->pplId;
    }

    public function getDestination(): string
    {
        return $this->destination;
    }

    public function getPrice(): ValueInterface
    {
        return $this->price;
    }

    public function getLength(): ValueRangeInterface
    {
        return $this->length;
    }

    public function getWidth(): ValueRangeInterface
    {
        return $this->width;
    }

    public function getHeight(): ValueRangeInterface
    {
        return $this->height;
    }

    public function getWeight(): ?ValueRangeInterface
    {
        return $this->weight;
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidTo(): ?\DateTimeImmutable
    {
        return $this->validTo;
    }

    public function getPplVersionMin(): int
    {
        return $this->pplVersionMin;
    }

    public function getPplVersionMax(): int
    {
        return $this->pplVersionMax;
    }
}
