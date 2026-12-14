<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\ValueInterface;

/**
 * @internal
 */
readonly class Value implements ValueInterface
{
    public function __construct(
        private float $amount,
        private string $unit,
    ) {
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }
}
