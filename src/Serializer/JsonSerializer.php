<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Serializer;

/**
 * Decodes JSON responses into typed objects via JsonMapper.
 *
 * @internal
 */
class JsonSerializer
{
    private readonly \JsonMapper $jsonMapper;

    public function __construct()
    {
        $this->jsonMapper = new \JsonMapper();
        $this->jsonMapper->bIgnoreVisibility = true;
    }

    /**
     * Decode a JSON response into a typed object.
     *
     * @template T of object
     * @param class-string<T> $targetClass
     * @return T
     *
     * @throws \JsonMapper_Exception
     * @throws \JsonException
     */
    public function decode(string $json, string $targetClass): object
    {
        $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);

        /** @var T $mapped */
        $mapped = $this->jsonMapper->map($data, new $targetClass());

        return $mapped;
    }
}
