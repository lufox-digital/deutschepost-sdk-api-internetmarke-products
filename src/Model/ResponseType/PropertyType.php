<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType;

/**
 * Single product property. Range properties carry the minimum in
 * initValueChar and the maximum in finalValueChar, both as strings.
 *
 * @internal
 */
class PropertyType
{
    private ?string $name = null;
    private ?string $initValueChar = null;
    private ?string $finalValueChar = null;
    private ?string $unit = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getInitValueChar(): ?string
    {
        return $this->initValueChar;
    }

    public function getFinalValueChar(): ?string
    {
        return $this->finalValueChar;
    }

    public function getUnit(): ?string
    {
        return $this->unit;
    }
}
