<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\Http;

use DeutschePost\Sdk\InternetmarkeProducts\Http\RedactingHttpMessageFormatter;
use Http\Message\Decorator\StreamDecorator;
use Nyholm\Psr7\Request;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\Stream;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;

class RedactingHttpMessageFormatterTest extends TestCase
{
    private RedactingHttpMessageFormatter $formatter;

    protected function setUp(): void
    {
        $this->formatter = new RedactingHttpMessageFormatter();
    }

    #[Test]
    public function redactsApiKeyHeader(): void
    {
        $request = new Request(
            'GET',
            'https://api.example.com/products/versions?profile=IM-PARTNER',
            [
                'dhl-api-key' => 'dummy-api-key-0815',
                'Accept' => 'application/json',
            ],
        );

        $output = $this->formatter->formatRequest($request);

        self::assertStringContainsString('dhl-api-key: [REDACTED]', $output);
        self::assertStringNotContainsString('dummy-api-key-0815', $output);
        self::assertStringContainsString('Accept: application/json', $output);
    }

    #[Test]
    public function redactsApiKeyHeaderCaseInsensitively(): void
    {
        $request = new Request('GET', 'https://api.example.com/', ['DHL-API-Key' => 'dummy-api-key-0815']);

        $output = $this->formatter->formatRequest($request);

        self::assertStringContainsString('DHL-API-Key: [REDACTED]', $output);
        self::assertStringNotContainsString('dummy-api-key-0815', $output);
    }

    #[Test]
    public function preservesResponseContent(): void
    {
        $response = new Response(
            200,
            ['Content-Type' => 'application/json'],
            '{"type":"PwsProducts","date":"14.12.26, 21:24"}',
        );

        $output = $this->formatter->formatResponse($response);

        self::assertStringContainsString('Content-Type: application/json', $output);
        self::assertStringContainsString('{"type":"PwsProducts","date":"14.12.26, 21:24"}', $output);
    }

    #[Test]
    public function formatsResponseForRequestLikeResponse(): void
    {
        $response = new Response(400, [], '{"errors":[]}');
        $request = new Request('GET', 'https://api.example.com/');

        self::assertSame(
            $this->formatter->formatResponse($response),
            $this->formatter->formatResponseForRequest($response, $request),
        );
    }

    #[Test]
    public function truncatesLongBody(): void
    {
        $response = new Response(200, ['Content-Type' => 'application/json'], str_repeat('a', 2000));

        $output = $this->formatter->formatResponse($response);

        self::assertStringContainsString(str_repeat('a', 1000) . '... [truncated]', $output);
        self::assertStringNotContainsString(str_repeat('a', 1001), $output);
    }

    #[Test]
    public function omitsEmptyBody(): void
    {
        $request = new Request('GET', 'https://api.example.com/info');

        self::assertSame("GET /info HTTP/1.1\nHost: api.example.com\n\n", $this->formatter->formatRequest($request));
    }

    #[Test]
    public function skipsNonSeekableBody(): void
    {
        $resource = fopen('php://temp', 'r+');
        fwrite($resource, 'streamed body');
        rewind($resource);
        $stream = new class (Stream::create($resource)) implements StreamInterface {
            use StreamDecorator;

            public function __construct(StreamInterface $stream)
            {
                $this->stream = $stream;
            }

            public function isSeekable(): bool
            {
                return false;
            }
        };
        $response = (new Response(200, ['Content-Type' => 'application/json']))->withBody($stream);

        $output = $this->formatter->formatResponse($response);

        self::assertStringEndsWith("Content-Type: application/json\n\n", $output);
        self::assertSame('streamed body', (string) $response->getBody());
    }

    #[Test]
    public function rewindsRequestStreamAfterReading(): void
    {
        $body = 'request body';
        $request = new Request('POST', 'https://api.example.com/', [], $body);

        $output = $this->formatter->formatRequest($request);

        self::assertStringEndsWith("\n\nrequest body", $output);
        self::assertSame($body, (string) $request->getBody());
    }

    #[Test]
    public function rewindsResponseStreamAfterReading(): void
    {
        $body = '{"status":"ok"}';
        $response = new Response(200, ['Content-Type' => 'application/json'], $body);

        $this->formatter->formatResponse($response);

        self::assertSame($body, (string) $response->getBody());
    }

    #[Test]
    public function formatsRequestLineCorrectly(): void
    {
        $request = new Request('GET', 'https://api.example.com/products/versions?profile=IM-PARTNER');

        $output = $this->formatter->formatRequest($request);

        self::assertStringContainsString('GET /products/versions?profile=IM-PARTNER HTTP/1.1', $output);
    }

    #[Test]
    public function formatsResponseStatusLineCorrectly(): void
    {
        $response = new Response(200);

        $output = $this->formatter->formatResponse($response);

        self::assertStringContainsString('HTTP/1.1 200 OK', $output);
    }

    #[Test]
    public function preservesNonSensitiveHeaders(): void
    {
        $request = new Request(
            'GET',
            'https://api.example.com/resource',
            [
                'Accept' => 'application/json',
                'User-Agent' => 'deutschepost-sdk/1.0',
                'X-Custom-Header' => 'custom-value',
            ],
        );

        $output = $this->formatter->formatRequest($request);

        self::assertStringContainsString('Accept: application/json', $output);
        self::assertStringContainsString('User-Agent: deutschepost-sdk/1.0', $output);
        self::assertStringContainsString('X-Custom-Header: custom-value', $output);
    }
}
