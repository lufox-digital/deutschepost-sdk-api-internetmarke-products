<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\ValueRangeInterface;

/**
 * @internal
 */
readonly class ValueRange implements ValueRangeInterface
{
    public function __construct(
        private float $min,
        private float $max,
        private string $unit,
    ) {
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function getMin(): float
    {
        return $this->min;
    }

    public function getMax(): float
    {
        return $this->max;
    }
}
