<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType;

/**
 * Named group of product properties, e.g. "DIMENSION".
 *
 * @internal
 */
class GroupedPropertyType
{
    private ?string $name = null;

    /** @var \DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\PropertyType[]|null */
    private ?array $properties = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @return PropertyType[]
     */
    public function getProperties(): array
    {
        return $this->properties ?? [];
    }
}
