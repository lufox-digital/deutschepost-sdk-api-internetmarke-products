<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Exception;

/**
 * Wraps arbitrary throwables into SDK exceptions.
 *
 * @internal
 */
class ServiceExceptionFactory
{
    /**
     * Idempotent exception converter for service catch-all blocks.
     *
     * Returns ServiceException instances unchanged (including subtypes
     * like AuthenticationErrorHttpException). Wraps everything else
     * in a generic ServiceException, with the API key removed from the
     * wrapped exception chain.
     */
    public static function create(\Throwable $exception): ServiceException
    {
        return $exception instanceof ServiceException
            ? $exception
            : new ServiceException($exception->getMessage(), $exception->getCode(), ClientExceptionRedactor::redact($exception));
    }
}
