<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Api;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\SalesProductInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\AuthenticationException;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\DetailedServiceException;
use DeutschePost\Sdk\InternetmarkeProducts\Exception\ServiceException;

/**
 * Retrieves postal products.
 *
 * @api
 */
interface ProductServiceInterface
{
    /**
     * Retrieve all current and future sales product versions available for the given profile.
     *
     * Product versions with missing or invalid data are skipped and logged as warning.
     *
     * @return SalesProductInterface[]
     *
     * @throws AuthenticationException if the API key is invalid
     * @throws DetailedServiceException if the API rejects the request, e.g. for an unknown profile
     * @throws ServiceException on any other failure
     */
    public function getProductVersions(string $profile = 'IM-PARTNER'): array;
}
