<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit;

use Dvsn\DemoshopFoundation\Service\BaseService;
use Dvsn\DemoshopFoundation\Service\OrderService;
use Dvsn\DemoshopFoundation\Service\VariantService;
use PHPUnit\Framework\TestCase;

/**
 * the seed scripts of the demo shops fetch three services by their id and call their methods with positional arguments.
 * every public method of these services is frozen here: name, parameters with type, name and default, and the return
 * type. a change to any of them breaks seed scripts that do not live in this repository, so this test is red on any
 * change and prints the current list.
 */
class FixtureApiContractTest extends TestCase
{
    /**
     * the frozen signatures; parseSql() got its return type string, which no caller can notice
     *
     * @var list<string>
     */
    private const SIGNATURES = [
        'BaseService::createCategory(string $deName, string $enName, ?string $parentId = NULL, ?string $afterCategoryId = NULL): Shopware\Core\Content\Category\CategoryEntity',
        'BaseService::createCustomer(?Shopware\Core\System\SalesChannel\SalesChannelEntity $salesChannel = NULL): Shopware\Core\Checkout\Customer\CustomerEntity',
        'BaseService::createHomeElementAlert(string $deContent, string $enContent, int $position, string $type = \'info\'): void',
        'BaseService::createHomeElementContent(string $deContent, string $enContent, int $position): void',
        'BaseService::createHomeElementProducts(array $productIds, int $position): void',
        'BaseService::createProduct(string $deName, string $enName, string $number, float $netPrice, float $grossPrice, Shopware\Core\Content\Category\CategoryEntity $category, ?Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaEntity $productMedia = NULL, ?Shopware\Core\System\SalesChannel\SalesChannelEntity $salesChannel = NULL, ?Shopware\Core\System\Tax\TaxEntity $tax = NULL, ?int $visibility = NULL): Shopware\Core\Content\Product\ProductEntity',
        'BaseService::createProductStreamAllProducts(): Shopware\Core\Content\ProductStream\ProductStreamEntity',
        'BaseService::createPromotion(string $name, string $code, string $type = \'percentage\', float $value = 10.0): Shopware\Core\Checkout\Promotion\PromotionEntity',
        'BaseService::createSalesChannel(string $name, string $url): Shopware\Core\System\SalesChannel\SalesChannelEntity',
        'BaseService::getDefaultRule(): Shopware\Core\Content\Rule\RuleEntity',
        'BaseService::getDefaultSalesChannel(): Shopware\Core\System\SalesChannel\SalesChannelEntity',
        'BaseService::getDefaultTax(): Shopware\Core\System\Tax\TaxEntity',
        'BaseService::getLanguages(): array',
        'BaseService::getLastCategory(): Shopware\Core\Content\Category\CategoryEntity',
        'BaseService::getRandomMedia(): Shopware\Core\Content\Media\MediaEntity',
        'BaseService::getRandomProducts(int $quantity, Shopware\Core\System\SalesChannel\SalesChannelContext $salesChannelContext): array',
        'BaseService::getRandomRule(): Shopware\Core\Content\Rule\RuleEntity',
        'BaseService::getSalesChannelContext(?Shopware\Core\Checkout\Customer\CustomerEntity $customer = NULL, ?string $salesChannelId = NULL): Shopware\Core\System\SalesChannel\SalesChannelContext',
        'BaseService::parseArray(array $arr): array',
        'BaseService::parseSql(string $query): string',
        'BaseService::regenerateSeoUrls(): void',
        'OrderService::createRandomOrder(?int $productQuantity = NULL, ?array $productsQuantity = NULL, ?string $customerId = NULL, ?string $salesChannelId = NULL): ?Shopware\Core\Checkout\Order\OrderEntity',
        'VariantService::updateTshirt(): void',
    ];

    public function testTheSignaturesOfTheServicesStayTheSame(): void
    {
        $actual = [];
        foreach ([BaseService::class, OrderService::class, VariantService::class] as $class) {
            foreach ($this->signatures($class) as $signature) {
                $actual[] = $signature;
            }
        }

        $list = implode('', array_map(static fn (string $signature): string => "        '" . $signature . "',\n", $actual));

        static::assertSame(self::SIGNATURES, $actual, "the public methods of the services have changed:\n" . $list);
    }

    public function testTheSignatureReadingSeesEveryPartOfAMethod(): void
    {
        $class = new class {
            public function create(string $name, ?int $position = null, float $value = 10.0, string $type = 'info'): ?\DateTimeImmutable
            {
                return $value > 100.0 ? null : new \DateTimeImmutable($name);
            }
        };

        $signatures = $this->signatures($class::class);

        static::assertCount(1, $signatures);
        static::assertStringEndsWith(
            "::create(string \$name, ?int \$position = NULL, float \$value = 10.0, string \$type = 'info'): ?DateTimeImmutable",
            $signatures[0],
        );
    }

    public function testTheServicesAreReachableUnderTheirClassNames(): void
    {
        $xml = (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Resources/config/services/service.xml');

        foreach ([BaseService::class, OrderService::class, VariantService::class] as $class) {
            static::assertMatchesRegularExpression(
                '#<service id="' . preg_quote($class, '#') . '"[^>]* public="true"#',
                $xml,
                $class . ' must stay a public service under its class name',
            );
        }
    }

    /**
     * the public methods a class declares itself, constructor left out
     *
     * @param class-string $class
     *
     * @return list<string>
     */
    private function signatures(string $class): array
    {
        $reflection = new \ReflectionClass($class);
        $short = $reflection->getShortName();
        $out = [];
        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class || $method->isConstructor()) {
                continue;
            }
            $parameters = [];
            foreach ($method->getParameters() as $parameter) {
                $text = ($parameter->hasType() ? $parameter->getType() . ' ' : '') . '$' . $parameter->getName();
                if ($parameter->isDefaultValueAvailable()) {
                    $text .= ' = ' . var_export($parameter->getDefaultValue(), true);
                }
                $parameters[] = $text;
            }
            $return = $method->hasReturnType() ? ': ' . $method->getReturnType() : '';
            $out[] = $short . '::' . $method->getName() . '(' . implode(', ', $parameters) . ')' . $return;
        }
        sort($out);

        return $out;
    }
}
