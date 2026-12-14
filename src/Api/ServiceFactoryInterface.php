<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Api;

/**
 * Primary SDK entry point. Creates ready-to-use service instances.
 *
 * @api
 */
interface ServiceFactoryInterface
{
    /**
     * Create a service for retrieving postal products.
     */
    public function createProductService(): ProductServiceInterface;
}
