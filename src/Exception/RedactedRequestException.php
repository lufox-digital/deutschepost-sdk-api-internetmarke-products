<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Exception;

use Http\Client\Exception as HttpClientException;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Copy of a PSR-18 request exception whose request no longer carries the API key.
 *
 * ServiceExceptionFactory puts it in place of the HTTP client's exception
 * in the getPrevious() chain of a ServiceException.
 *
 * @internal
 */
class RedactedRequestException extends \RuntimeException implements RequestExceptionInterface, HttpClientException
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
