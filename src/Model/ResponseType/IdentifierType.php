<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType;

/**
 * External identifier of a sales product, e.g. the PPL product id.
 *
 * @internal
 */
class IdentifierType
{
    private ?string $extIdSource = null;
    private ?string $extProductid = null;
    private ?string $extProductname = null;

    public function getExtIdSource(): ?string
    {
        return $this->extIdSource;
    }

    public function getExtProductId(): ?string
    {
        return $this->extProductid;
    }

    public function getExtProductName(): ?string
    {
        return $this->extProductname;
    }
}
