<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Api\Data;

/**
 * Minimum and maximum with unit, e.g. a length in mm or a weight in g.
 *
 * @api
 */
interface ValueRangeInterface
{
    public function getUnit(): string;

    public function getMin(): float;

    public function getMax(): float;
}
