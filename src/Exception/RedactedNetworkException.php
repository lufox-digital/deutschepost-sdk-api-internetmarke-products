<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Exception;

use Http\Client\Exception as HttpClientException;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Copy of a PSR-18 network exception whose request no longer carries the API key.
 *
 * ServiceExceptionFactory puts it in place of the HTTP client's exception
 * in the getPrevious() chain of a ServiceException.
 *
 * @internal
 */
class RedactedNetworkException extends \RuntimeException implements NetworkExceptionInterface, HttpClientException
{
    private readonly RequestInterface $request;

    public function __construct(string $message, int $code, RequestInterface $request, ?\Throwable $previous = null)
    {
        $this->request = $request->withoutHeader('dhl-api-key');
        parent::__construct($message, $code, $previous);
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}
