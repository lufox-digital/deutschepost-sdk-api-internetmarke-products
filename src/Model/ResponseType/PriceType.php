<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType;

/**
 * Price entry of a sales product.
 *
 * @internal
 */
class PriceType
{
    /** Kept raw (mixed), type-checked by SalesProductMapper. */
    private mixed $grosspriceCommercial = null;
    private ?string $currency = null;

    public function getGrosspriceCommercial(): mixed
    {
        return $this->grosspriceCommercial;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }
}
