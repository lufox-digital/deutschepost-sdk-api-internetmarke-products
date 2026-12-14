<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Http;

use Http\Message\Formatter;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * HTTP message formatter that redacts sensitive data from log output.
 *
 * Prevents credential leakage by redacting the API key header.
 * Bodies are truncated: the full product versions response exceeds 1 MB.
 *
 * @internal
 */
final class RedactingHttpMessageFormatter implements Formatter
{
    private const int MAX_BODY_LENGTH = 1000;

    private const string REDACTED = '[REDACTED]';

    /**
     * Lowercase header names whose values must be fully redacted.
     *
     * @var list<string>
     */
    private const array SENSITIVE_HEADERS = [
        'dhl-api-key',
    ];

    public function formatRequest(RequestInterface $request): string
    {
        $message = sprintf(
            "%s %s HTTP/%s\n",
            $request->getMethod(),
            $request->getRequestTarget(),
            $request->getProtocolVersion(),
        );

        return $message . $this->formatHeadersAndBody($request);
    }

    public function formatResponse(ResponseInterface $response): string
    {
        $message = sprintf(
            "HTTP/%s %s %s\n",
            $response->getProtocolVersion(),
            $response->getStatusCode(),
            $response->getReasonPhrase(),
        );

        return $message . $this->formatHeadersAndBody($response);
    }

    public function formatResponseForRequest(ResponseInterface $response, RequestInterface $request): string
    {
        return $this->formatResponse($response);
    }

    private function formatHeadersAndBody(MessageInterface $httpMessage): string
    {
        $message = '';

        foreach ($httpMessage->getHeaders() as $name => $values) {
            $headerValue = implode(', ', $values);

            if (in_array(strtolower((string) $name), self::SENSITIVE_HEADERS, true)) {
                $headerValue = self::REDACTED;
            }

            $message .= $name . ': ' . $headerValue . "\n";
        }

        return $message . "\n" . $this->formatBody($httpMessage);
    }

    private function formatBody(MessageInterface $httpMessage): string
    {
        $stream = $httpMessage->getBody();

        if (!$stream->isSeekable()) {
            return '';
        }

        $body = $stream->__toString();
        $stream->rewind();

        if (mb_strlen($body) > self::MAX_BODY_LENGTH) {
            return mb_substr($body, 0, self::MAX_BODY_LENGTH) . '... [truncated]';
        }

        return $body;
    }
}
