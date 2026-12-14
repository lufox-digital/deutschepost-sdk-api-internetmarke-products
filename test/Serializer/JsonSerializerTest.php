<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\Serializer;

use DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\ProductVersionsResponse;
use DeutschePost\Sdk\InternetmarkeProducts\Serializer\JsonSerializer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class JsonSerializerTest extends TestCase
{
    #[Test]
    public function decodeThrowsOnMalformedJson(): void
    {
        $serializer = new JsonSerializer();

        $this->expectException(\JsonException::class);

        $serializer->decode('not valid json{', ProductVersionsResponse::class);
    }

    #[Test]
    public function decodeIgnoresUnexpectedExtraFields(): void
    {
        $json = json_encode([
            'type' => 'PwsProducts',
            'date' => '14.12.26, 21:24',
            'salesProducts' => [
                ['productid' => 1, 'unexpectedField' => 'ignored', 'propertiesDest' => [['a' => 1]]],
            ],
        ], JSON_THROW_ON_ERROR);

        $result = (new JsonSerializer())->decode($json, ProductVersionsResponse::class);

        self::assertInstanceOf(ProductVersionsResponse::class, $result);
        self::assertCount(1, $result->getSalesProducts());
        self::assertSame('1', $result->getSalesProducts()[0]->getProductId());
    }

    #[Test]
    public function decodeHandlesMissingSalesProducts(): void
    {
        $result = (new JsonSerializer())->decode('{"type":"PwsProducts"}', ProductVersionsResponse::class);

        self::assertSame([], $result->getSalesProducts());
    }
}
