<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Api\Data;

/**
 * One version of a sales product (current or future).
 *
 * The same product id can occur several times with different versions
 * and validity periods.
 *
 * @api
 */
interface SalesProductInterface
{
    /**
     * Obtain unique ID in the ProdWS system.
     */
    public function getId(): string;

    /**
     * Obtain name of product in the PPL system.
     */
    public function getName(): string;

    /**
     * Obtain product revision number in the ProdWS system.
     */
    public function getVersion(): int;

    /**
     * Obtain unique ID in the PPL system.
     */
    public function getPPLId(): string;

    /**
     * Obtain shipping destination of the product.
     *
     * @return string enum, national or international
     */
    public function getDestination(): string;

    /**
     * Obtain gross price of the product.
     */
    public function getPrice(): ValueInterface;

    /**
     * Obtain min and max length of the product.
     */
    public function getLength(): ValueRangeInterface;

    /**
     * Obtain min and max width of the product.
     */
    public function getWidth(): ValueRangeInterface;

    /**
     * Obtain min and max height of the product.
     */
    public function getHeight(): ValueRangeInterface;

    /**
     * Obtain min and max weight of the product.
     *
     * Note that e.g. "Postkarte" product has no volume and therefore no weight limitations.
     */
    public function getWeight(): ?ValueRangeInterface;

    /**
     * Obtain start of the product version's validity (Europe/Berlin).
     */
    public function getValidFrom(): \DateTimeImmutable;

    /**
     * Obtain end of the product version's validity (Europe/Berlin), null if open-ended.
     */
    public function getValidTo(): ?\DateTimeImmutable;

    /**
     * Obtain the lowest PPL version the product version is valid for.
     */
    public function getPplVersionMin(): int;

    /**
     * Obtain the highest PPL version the product version is valid for.
     */
    public function getPplVersionMax(): int;
}
