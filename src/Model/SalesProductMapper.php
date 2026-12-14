<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Model;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\SalesProductInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\PropertyType;
use DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\SalesProductType;

/**
 * Converts a raw sales product from the API response into the SDK's data model.
 *
 * @internal
 */
class SalesProductMapper
{
    private const string PPL_SOURCE = 'PPL';

    private const string DIMENSION_GROUP = 'DIMENSION';

    private const string DATE_FORMAT = '!Y-m-d\TH:i:s';

    /**
     * The API sends local German time without offset.
     */
    private const string TIMEZONE = 'Europe/Berlin';

    /**
     * @throws \UnexpectedValueException if the product lacks data the SDK requires
     */
    public function map(SalesProductType $product): SalesProductInterface
    {
        $id = $this->required($product->getProductId(), 'productid', '?');
        $context = sprintf('Sales product %s', $id);

        $pplIdentifier = null;
        foreach ($product->getIdentifier() as $identifier) {
            if ($identifier->getExtIdSource() === self::PPL_SOURCE) {
                $pplIdentifier = $identifier;
                break;
            }
        }

        if ($pplIdentifier?->getExtProductId() === null || $pplIdentifier->getExtProductName() === null) {
            throw new \UnexpectedValueException(sprintf('%s has no PPL identifier.', $context));
        }

        $price = $product->getPrices()[0] ?? null;
        $amount = $price?->getGrosspriceCommercial();
        $currency = $price?->getCurrency();
        if ((!is_int($amount) && !is_float($amount)) || $currency === null) {
            throw new \UnexpectedValueException(sprintf('%s has no valid price.', $context));
        }

        $dimensions = $this->getDimensions($product);
        $endDate = $product->getEndDate();

        return new SalesProduct(
            id: $id,
            name: $pplIdentifier->getExtProductName(),
            version: $this->requiredInt($product->getVersion(), 'version', $id),
            pplId: $pplIdentifier->getExtProductId(),
            destination: $this->required($product->getTransport(), 'transport', $id),
            price: new Value((float) $amount, $currency),
            length: $this->createRange($dimensions, 'LAENGE', $id),
            width: $this->createRange($dimensions, 'BREITE', $id),
            height: $this->createRange($dimensions, 'HOEHE', $id),
            weight: isset($dimensions['GEWICHT']) ? $this->createRange($dimensions, 'GEWICHT', $id) : null,
            validFrom: $this->parseDate($this->required($product->getStartDate(), 'startDate', $id), 'startDate', $id),
            validTo: $endDate === null ? null : $this->parseDate($endDate, 'endDate', $id),
            pplVersionMin: $this->requiredInt($product->getPplVersionMin(), 'pplVersionMin', $id),
            pplVersionMax: $this->requiredInt($product->getPplVersionMax(), 'pplVersionMax', $id),
        );
    }

    private function required(?string $value, string $field, string $id): string
    {
        if ($value === null) {
            throw new \UnexpectedValueException(sprintf('Sales product %s has no %s.', $id, $field));
        }

        return $value;
    }

    /**
     * Accept JSON integers only; numeric strings and floats are rejected.
     */
    private function requiredInt(mixed $value, string $field, string $id): int
    {
        if (!is_int($value)) {
            throw new \UnexpectedValueException(sprintf('Sales product %s has no valid %s.', $id, $field));
        }

        return $value;
    }

    /**
     * @return array<string, PropertyType>
     */
    private function getDimensions(SalesProductType $product): array
    {
        $dimensions = [];

        foreach ($product->getGroupedProperties() as $group) {
            if ($group->getName() !== self::DIMENSION_GROUP) {
                continue;
            }

            foreach ($group->getProperties() as $property) {
                $dimensions[(string) $property->getName()] = $property;
            }
        }

        return $dimensions;
    }

    /**
     * @param array<string, PropertyType> $dimensions
     */
    private function createRange(array $dimensions, string $name, string $id): ValueRange
    {
        $property = $dimensions[$name] ?? null;
        $min = $property?->getInitValueChar();
        $max = $property?->getFinalValueChar();
        $unit = $property?->getUnit();

        if (!is_numeric($min) || !is_numeric($max) || $unit === null) {
            throw new \UnexpectedValueException(sprintf('Sales product %s has no valid %s range.', $id, $name));
        }

        return new ValueRange((float) $min, (float) $max, $unit);
    }

    private function parseDate(string $value, string $field, string $id): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat(self::DATE_FORMAT, $value, new \DateTimeZone(self::TIMEZONE));

        if ($date === false || \DateTimeImmutable::getLastErrors() !== false) {
            throw new \UnexpectedValueException(
                sprintf('Sales product %s has an invalid %s "%s".', $id, $field, $value)
            );
        }

        return $date;
    }
}
