<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Api\Data;

/**
 * Amount with unit, e.g. a price in EUR.
 *
 * @api
 */
interface ValueInterface
{
    public function getUnit(): string;

    public function getAmount(): float;
}
