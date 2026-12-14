<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\InternetmarkeProducts\Test\Model;

use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\SalesProductInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Api\Data\ValueRangeInterface;
use DeutschePost\Sdk\InternetmarkeProducts\Model\ResponseType\SalesProductType;
use DeutschePost\Sdk\InternetmarkeProducts\Model\SalesProductMapper;
use DeutschePost\Sdk\InternetmarkeProducts\Serializer\JsonSerializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SalesProductMapperTest extends TestCase
{
    private string $defaultTimezone;

    protected function setUp(): void
    {
        $this->defaultTimezone = date_default_timezone_get();
        date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->defaultTimezone);
    }

    /**
     * A sales product in the raw API shape, with values chosen so that
     * look-alike fields (name vs. extProductname, commercial vs. calculated
     * price) differ.
     *
     * @return array<string, mixed>
     */
    private static function product(): array
    {
        return [
            'productid' => 4711,
            'name' => 'Internal product name',
            'version' => 7,
            'startDate' => '2027-01-01T00:00:00',
            'endDate' => '2027-06-30T23:59:59',
            'transport' => 'national',
            'pplVersionMin' => 61,
            'pplVersionMax' => 62,
            'identifier' => [
                ['extProductname' => 'Other name', 'extProductid' => '999', 'extIdSource' => 'OTHER'],
                ['extProductname' => 'Großbrief', 'extProductid' => '1020', 'extIdSource' => 'PPL'],
            ],
            'prices' => [
                [
                    'currency' => 'EUR',
                    'grosspriceCalculated' => 1.99,
                    'grosspriceCommercial' => 1.8,
                    'startdatePrice' => '2027-01-01T00:00:00',
                ],
            ],
            'groupedProperties' => [
                [
                    'name' => 'DIMENSION',
                    'properties' => [
                        ['name' => 'LAENGE', 'initValueChar' => '100', 'finalValueChar' => '353', 'unit' => 'mm'],
                        ['name' => 'BREITE', 'initValueChar' => '70', 'finalValueChar' => '250', 'unit' => 'mm'],
                        ['name' => 'HOEHE', 'initValueChar' => '0', 'finalValueChar' => '20', 'unit' => 'mm'],
                        ['name' => 'GEWICHT', 'initValueChar' => '0', 'finalValueChar' => '500', 'unit' => 'g'],
                    ],
                ],
                // Decoy after DIMENSION: a last-wins lookup over all groups would pick it up.
                [
                    'name' => 'Frankierart',
                    'properties' => [
                        ['name' => 'LAENGE', 'initValueChar' => '1', 'finalValueChar' => null, 'unit' => null],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $product
     */
    private function map(array $product): SalesProductInterface
    {
        $type = (new JsonSerializer())->decode(json_encode($product, JSON_THROW_ON_ERROR), SalesProductType::class);

        return (new SalesProductMapper())->map($type);
    }

    #[Test]
    public function mapsIdentityFromPplIdentifier(): void
    {
        $product = $this->map(self::product());

        self::assertSame('4711', $product->getId());
        self::assertSame(7, $product->getVersion());
        self::assertSame('1020', $product->getPPLId());
        self::assertSame('Großbrief', $product->getName());
        self::assertSame('national', $product->getDestination());
        self::assertSame(61, $product->getPplVersionMin());
        self::assertSame(62, $product->getPplVersionMax());
    }

    #[Test]
    public function acceptsProductIdAsString(): void
    {
        $data = self::product();
        $data['productid'] = '4711';

        self::assertSame('4711', $this->map($data)->getId());
    }

    #[Test]
    public function mapsCommercialGrossPrice(): void
    {
        $price = $this->map(self::product())->getPrice();

        self::assertSame(1.8, $price->getAmount());
        self::assertSame('EUR', $price->getUnit());
    }

    #[Test]
    public function mapsIntegerPriceAsFloat(): void
    {
        $data = self::product();
        $data['prices'][0]['grosspriceCommercial'] = 10;

        self::assertSame(10.0, $this->map($data)->getPrice()->getAmount());
    }

    #[Test]
    public function mapsDimensionsFromDimensionGroupOnly(): void
    {
        $product = $this->map(self::product());

        $range = static fn (?ValueRangeInterface $r): array => [$r?->getMin(), $r?->getMax(), $r?->getUnit()];

        self::assertSame([100.0, 353.0, 'mm'], $range($product->getLength()));
        self::assertSame([70.0, 250.0, 'mm'], $range($product->getWidth()));
        self::assertSame([0.0, 20.0, 'mm'], $range($product->getHeight()));
        self::assertSame([0.0, 500.0, 'g'], $range($product->getWeight()));
    }

    #[Test]
    public function mapsMissingWeightToNull(): void
    {
        $data = self::product();
        array_pop($data['groupedProperties'][0]['properties']);

        self::assertNull($this->map($data)->getWeight());
    }

    #[Test]
    public function parsesDatesAsBerlinTime(): void
    {
        $product = $this->map(self::product());

        self::assertSame('Europe/Berlin', $product->getValidFrom()->getTimezone()->getName());
        self::assertSame('2027-01-01T00:00:00+01:00', $product->getValidFrom()->format(DATE_ATOM));
        self::assertNotNull($product->getValidTo());
        self::assertSame('2027-06-30T23:59:59+02:00', $product->getValidTo()->format(DATE_ATOM));
    }

    #[Test]
    public function mapsMissingOrNullEndDateToNull(): void
    {
        $data = self::product();
        unset($data['endDate']);
        self::assertNull($this->map($data)->getValidTo());

        $data['endDate'] = null;
        self::assertNull($this->map($data)->getValidTo());
    }

    /**
     * @return array<string, array{\Closure(array<string, mixed>): array<string, mixed>, string}>
     */
    public static function incompleteProductProvider(): array
    {
        return [
            'no PPL identifier' => [
                static function (array $p): array {
                    unset($p['identifier'][1]);
                    return $p;
                },
                'PPL',
            ],
            'no price' => [
                static function (array $p): array {
                    $p['prices'] = [];
                    return $p;
                },
                'price',
            ],
            'no length' => [
                static function (array $p): array {
                    unset($p['groupedProperties'][0]['properties'][0]);
                    $p['groupedProperties'][0]['properties'] = array_values($p['groupedProperties'][0]['properties']);
                    return $p;
                },
                'LAENGE',
            ],
            'non-numeric dimension' => [
                static function (array $p): array {
                    $p['groupedProperties'][0]['properties'][1]['finalValueChar'] = 'n/a';
                    return $p;
                },
                'BREITE',
            ],
            'no start date' => [
                static function (array $p): array {
                    unset($p['startDate']);
                    return $p;
                },
                'startDate',
            ],
            'invalid start date' => [
                static function (array $p): array {
                    $p['startDate'] = '01.01.2027';
                    return $p;
                },
                'startDate',
            ],
            'overflowing start date' => [
                static function (array $p): array {
                    $p['startDate'] = '2027-02-30T00:00:00';
                    return $p;
                },
                'startDate',
            ],
            'invalid end date' => [
                static function (array $p): array {
                    $p['endDate'] = '2027-06-30';
                    return $p;
                },
                'endDate',
            ],
            'no product id' => [
                static function (array $p): array {
                    unset($p['productid']);
                    return $p;
                },
                'productid',
            ],
            'no version' => [
                static function (array $p): array {
                    unset($p['version']);
                    return $p;
                },
                'version',
            ],
            'no transport' => [
                static function (array $p): array {
                    unset($p['transport']);
                    return $p;
                },
                'transport',
            ],
            'no PPL version min' => [
                static function (array $p): array {
                    unset($p['pplVersionMin']);
                    return $p;
                },
                'pplVersionMin',
            ],
            'non-numeric version' => [
                static function (array $p): array {
                    $p['version'] = 'abc';
                    return $p;
                },
                'version',
            ],
            'numeric-string version' => [
                static function (array $p): array {
                    $p['version'] = '7';
                    return $p;
                },
                'version',
            ],
            'float version' => [
                static function (array $p): array {
                    $p['version'] = 7.5;
                    return $p;
                },
                'version',
            ],
            'non-numeric PPL version min' => [
                static function (array $p): array {
                    $p['pplVersionMin'] = 'x';
                    return $p;
                },
                'pplVersionMin',
            ],
            'numeric-string PPL version max' => [
                static function (array $p): array {
                    $p['pplVersionMax'] = '62';
                    return $p;
                },
                'pplVersionMax',
            ],
            'non-numeric price' => [
                static function (array $p): array {
                    $p['prices'][0]['grosspriceCommercial'] = 'n/a';
                    return $p;
                },
                'price',
            ],
            'numeric-string price' => [
                static function (array $p): array {
                    $p['prices'][0]['grosspriceCommercial'] = '1.8';
                    return $p;
                },
                'price',
            ],
            'list as price' => [
                static function (array $p): array {
                    $p['prices'][0]['grosspriceCommercial'] = [1.8];
                    return $p;
                },
                'price',
            ],
            'no PPL version max' => [
                static function (array $p): array {
                    unset($p['pplVersionMax']);
                    return $p;
                },
                'pplVersionMax',
            ],
        ];
    }

    /**
     * @param \Closure(array<string, mixed>): array<string, mixed> $modify
     */
    #[Test]
    #[DataProvider('incompleteProductProvider')]
    public function rejectsIncompleteProduct(\Closure $modify, string $expectedMessagePart): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote($expectedMessagePart, '/') . '/');

        $this->map($modify(self::product()));
    }
}
