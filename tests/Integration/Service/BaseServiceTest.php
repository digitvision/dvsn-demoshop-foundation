<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Service;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementEntity;
use Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Promotion\Aggregate\PromotionDiscount\PromotionDiscountEntity;
use Shopware\Core\Checkout\Promotion\PromotionEntity;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaEntity;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\ProductStream\ProductStreamEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

/**
 * every method of the service the seed scripts call most, with its defaults and with each optional parameter
 */
class BaseServiceTest extends IntegrationTestCase
{
    public function testGetLanguagesNamesTheGermanAndTheEnglishLanguage(): void
    {
        $languages = $this->baseService()->getLanguages();

        static::assertSame(['de', 'en'], array_keys($languages));
        static::assertSame('de-DE', $this->localeOf($languages['de']));
        static::assertSame('en-GB', $this->localeOf($languages['en']));
    }

    public function testGetDefaultSalesChannelIsTheStorefrontWithItsDomains(): void
    {
        $salesChannel = $this->baseService()->getDefaultSalesChannel();

        static::assertSame(Defaults::SALES_CHANNEL_TYPE_STOREFRONT, $salesChannel->getTypeId());
        static::assertNotNull($salesChannel->getDomains());
        static::assertCount(2, $salesChannel->getDomains());
    }

    public function testGetDefaultTaxIsTheTaxWithTheLowestPosition(): void
    {
        $expected = $this->fetchOne('SELECT LOWER(HEX(id)) FROM tax ORDER BY position ASC LIMIT 1');

        static::assertSame($expected, $this->baseService()->getDefaultTax()->getId());
    }

    public function testGetDefaultRuleIsARuleThatIsAlwaysValid(): void
    {
        $rule = $this->baseService()->getDefaultRule();

        static::assertGreaterThan(0, (int) $this->fetchOne('SELECT COUNT(*) FROM rule_condition WHERE rule_id = UNHEX(?) AND type = ?', $rule->getId(), 'alwaysValid'));
    }

    public function testGetRandomMediaIsTheMediaOfAProduct(): void
    {
        $media = $this->baseService()->getRandomMedia();

        static::assertGreaterThan(0, (int) $this->fetchOne('SELECT COUNT(*) FROM product_media WHERE media_id = UNHEX(?)', $media->getId()));
    }

    public function testGetRandomRuleIsAnExistingRule(): void
    {
        $rule = $this->baseService()->getRandomRule();

        static::assertSame(1, (int) $this->fetchOne('SELECT COUNT(*) FROM rule WHERE id = UNHEX(?)', $rule->getId()));
    }

    public function testGetRandomProductsGivesAListOfProductsWithoutVariants(): void
    {
        $products = $this->baseService()->getRandomProducts(3, $this->baseService()->getSalesChannelContext());

        static::assertCount(3, $products);
        static::assertCount(3, array_unique(array_map(static fn (SalesChannelProductEntity $product): string => $product->getId(), $products)));
        foreach ($products as $product) {
            static::assertInstanceOf(SalesChannelProductEntity::class, $product);
            static::assertSame(0, (int) $product->getChildCount());
        }
    }

    public function testAskingForMoreProductsThanTheSalesChannelShowsGivesAllOfThem(): void
    {
        $context = $this->baseService()->getSalesChannelContext();
        $all = \count($this->baseService()->getRandomProducts(100000, $context));

        static::assertGreaterThan(3, $all);
        static::assertCount($all, $this->baseService()->getRandomProducts($all + 5, $context));
    }

    /**
     * a seed script that calls mt_srand() gets the same picks on every run, and its own draws afterwards stay the same
     */
    public function testRandomPicksFollowTheSeedOfTheCaller(): void
    {
        $context = $this->baseService()->getSalesChannelContext();

        mt_srand(7);
        $first = [
            $this->baseService()->getRandomMedia()->getId(),
            $this->baseService()->getRandomRule()->getId(),
            implode(',', array_map(static fn (SalesChannelProductEntity $product): string => $product->getId(), $this->baseService()->getRandomProducts(4, $context))),
            mt_rand(),
        ];
        mt_srand(7);
        $second = [
            $this->baseService()->getRandomMedia()->getId(),
            $this->baseService()->getRandomRule()->getId(),
            implode(',', array_map(static fn (SalesChannelProductEntity $product): string => $product->getId(), $this->baseService()->getRandomProducts(4, $context))),
            mt_rand(),
        ];

        static::assertSame($first, $second);
    }

    public function testAProductWithoutPictureKeepsTheSeedOfTheCaller(): void
    {
        $category = $this->baseService()->createCategory('Kategorie', 'Category');

        mt_srand(11);
        $this->baseService()->createProduct('Produkt', 'Product', 'DVSNIT4', 10.0, 11.9, $category);
        $first = mt_rand();
        mt_srand(11);
        $this->baseService()->createProduct('Produkt', 'Product', 'DVSNIT5', 10.0, 11.9, $category);
        $second = mt_rand();

        static::assertSame($first, $second);
    }

    public function testGetSalesChannelContextUsesTheTestCustomerOnTheStorefront(): void
    {
        $context = $this->baseService()->getSalesChannelContext();

        static::assertSame('max@mustermann.de', $context->getCustomer()?->getEmail());
        static::assertSame($this->baseService()->getDefaultSalesChannel()->getId(), $context->getSalesChannelId());
        static::assertSame($this->fetchOne('SELECT LOWER(HEX(id)) FROM sales_channel_domain WHERE sales_channel_id = UNHEX(?) ORDER BY url LIMIT 1', $context->getSalesChannelId()), $context->getDomainId());
        static::assertSame($this->baseService()->getLanguages()['de'], $context->getLanguageId());
    }

    public function testGetSalesChannelContextUsesTheGivenCustomer(): void
    {
        $customer = $this->baseService()->createCustomer();

        $context = $this->baseService()->getSalesChannelContext($customer, $this->baseService()->getDefaultSalesChannel()->getId());

        static::assertSame($customer->getId(), $context->getCustomer()?->getId());
    }

    public function testCreatePromotionMakesAPercentageCodeForTheStorefront(): void
    {
        $promotion = $this->promotion($this->baseService()->createPromotion('Prüfaktion', 'PRUEF10')->getId());
        $discount = $promotion->getDiscounts()?->first();

        static::assertSame('PRUEF10', $promotion->getCode());
        static::assertTrue($promotion->isActive());
        static::assertTrue($promotion->isUseCodes());
        static::assertSame('Prüfaktion', $promotion->getTranslation('name'));
        static::assertInstanceOf(PromotionDiscountEntity::class, $discount);
        static::assertSame('percentage', $discount->getType());
        static::assertSame(10.0, $discount->getValue());
        static::assertSame('cart', $discount->getScope());
        static::assertSame($this->baseService()->getDefaultSalesChannel()->getId(), $promotion->getSalesChannels()?->first()?->getSalesChannelId());
    }

    public function testCreatePromotionTakesTheValue(): void
    {
        $promotion = $this->promotion($this->baseService()->createPromotion('Prüfaktion', 'PRUEF25', 'percentage', 25.0)->getId());

        static::assertSame(25.0, $promotion->getDiscounts()?->first()?->getValue());
    }

    public function testCreatePromotionTakesAnAbsoluteDiscount(): void
    {
        $promotion = $this->promotion($this->baseService()->createPromotion('Fünf Euro', 'FUENF', 'absolute', 5.0)->getId());

        $discount = $promotion->getDiscounts()?->first();
        static::assertNotNull($discount);
        static::assertSame('absolute', $discount->getType());
        static::assertSame(5.0, $discount->getValue());
    }

    public function testCreateProductStreamAllProductsFiltersForActiveProducts(): void
    {
        $stream = $this->baseService()->createProductStreamAllProducts();

        /** @var ProductStreamEntity $stream */
        $stream = $this->repository('product_stream')->search((new Criteria([$stream->getId()]))->addAssociation('filters'), $this->context())->first();

        static::assertSame('All products', $stream->getName());
        static::assertCount(3, $stream->getFilters() ?? []);
        static::assertSame(1, (int) $this->fetchOne("SELECT COUNT(*) FROM product_stream_filter WHERE product_stream_id = UNHEX(?) AND field = 'active' AND value = '1'", $stream->getId()));
    }

    public function testGetLastCategoryIsTheNewestChildOfTheFirstRoot(): void
    {
        $root = $this->fetchOne('SELECT LOWER(HEX(id)) FROM category WHERE level = 1 ORDER BY auto_increment ASC LIMIT 1');
        $expected = $this->fetchOne('SELECT LOWER(HEX(id)) FROM category WHERE parent_id = UNHEX(?) ORDER BY auto_increment DESC LIMIT 1', $root);

        static::assertSame($expected, $this->baseService()->getLastCategory()->getId());
    }

    public function testCreateCategoryWithoutParentComesAfterTheLastCategory(): void
    {
        $last = $this->baseService()->getLastCategory();

        $category = $this->category($this->baseService()->createCategory('Kategorie', 'Category')->getId());

        static::assertSame($last->getParentId(), $category->getParentId());
        static::assertSame($last->getId(), $category->getAfterCategoryId());
        static::assertSame('page', $category->getType());
        static::assertTrue($category->getActive());
        static::assertTrue($category->getVisible());
        static::assertSame('Kategorie', $this->translation('category', $category->getId(), 'de', 'name'));
        static::assertSame('Category', $this->translation('category', $category->getId(), 'en', 'name'));
    }

    public function testCreateCategoryTakesParentAndPredecessor(): void
    {
        $parent = $this->baseService()->getLastCategory();
        $first = $this->baseService()->createCategory('Erste', 'First', $parent->getId());

        $second = $this->category($this->baseService()->createCategory('Zweite', 'Second', $parent->getId(), $first->getId())->getId());

        static::assertSame($parent->getId(), $second->getParentId());
        static::assertSame($first->getId(), $second->getAfterCategoryId());
    }

    public function testCreateProductWithTheDefaults(): void
    {
        $category = $this->baseService()->createCategory('Kategorie', 'Category');

        $product = $this->product($this->baseService()->createProduct('Produkt', 'Product', 'DVSNIT1', 10.0, 11.9, $category)->getId());
        $media = $product->getMedia()?->first();

        static::assertSame('DVSNIT1', $product->getProductNumber());
        static::assertTrue($product->getActive());
        static::assertSame(100, $product->getStock());
        $price = $product->getPrice()?->getCurrencyPrice(Defaults::CURRENCY);
        static::assertNotNull($price);
        static::assertSame(11.9, $price->getGross());
        static::assertSame(10.0, $price->getNet());
        static::assertSame($this->baseService()->getDefaultTax()->getId(), $product->getTaxId());
        static::assertSame([$category->getId()], array_values($product->getCategoryIds() ?? []));
        $visibility = $product->getVisibilities()->first();
        static::assertNotNull($visibility);
        static::assertSame(30, $visibility->getVisibility());
        static::assertSame($this->baseService()->getDefaultSalesChannel()->getId(), $visibility->getSalesChannelId());
        static::assertSame('Produkt', $this->translation('product', $product->getId(), 'de', 'name'));
        static::assertSame('Product', $this->translation('product', $product->getId(), 'en', 'name'));
        static::assertStringStartsWith('Lorem ipsum', (string) $this->translation('product', $product->getId(), 'de', 'description'));
        static::assertInstanceOf(ProductMediaEntity::class, $media);
        static::assertSame($media->getMediaId(), $product->getCover()?->getMediaId());
    }

    public function testCreateProductTakesMediaSalesChannelTaxAndVisibility(): void
    {
        $category = $this->baseService()->createCategory('Kategorie', 'Category');
        $salesChannel = $this->baseService()->createSalesChannel('Zweiter Kanal', 'http://zweiter-kanal.example');
        /** @var ProductMediaEntity $productMedia */
        $productMedia = $this->repository('product_media')->search((new Criteria())->addSorting(new FieldSorting('id'))->setLimit(1), $this->context())->first();
        $tax = $this->fetchOne('SELECT LOWER(HEX(id)) FROM tax ORDER BY position DESC LIMIT 1');
        /** @var \Shopware\Core\System\Tax\TaxEntity $taxEntity */
        $taxEntity = $this->repository('tax')->search(new Criteria([$tax]), $this->context())->first();

        $product = $this->product($this->baseService()->createProduct('Produkt', 'Product', 'DVSNIT2', 10.0, 11.9, $category, $productMedia, $salesChannel, $taxEntity, 10)->getId());

        static::assertSame($tax, $product->getTaxId());
        static::assertSame($productMedia->getMediaId(), $product->getMedia()?->first()?->getMediaId());
        $visibility = $product->getVisibilities()->first();
        static::assertNotNull($visibility);
        static::assertSame($salesChannel->getId(), $visibility->getSalesChannelId());
        static::assertSame(10, $visibility->getVisibility());
    }

    /**
     * the cover of a new product is its own picture row, so it stays when the product the picture came from is deleted
     */
    public function testTheCoverOfANewProductIsItsOwnPicture(): void
    {
        $category = $this->baseService()->createCategory('Kategorie', 'Category');
        $donor = $this->baseService()->createProduct('Spender', 'Donor', 'DVSNIT6', 10.0, 11.9, $category);
        $donorMedia = $this->product($donor->getId())->getMedia()?->first();
        static::assertInstanceOf(ProductMediaEntity::class, $donorMedia);

        $product = $this->baseService()->createProduct('Produkt', 'Product', 'DVSNIT7', 10.0, 11.9, $category, $donorMedia);
        $this->repository('product')->delete([['id' => $donor->getId()]], $this->context());
        $loaded = $this->product($product->getId());

        static::assertSame($loaded->getMedia()?->first()?->getId(), $loaded->getCoverId());
        static::assertSame($donorMedia->getMediaId(), $loaded->getCover()?->getMediaId());
    }

    public function testRandomCustomersFollowTheSeedOfTheCaller(): void
    {
        mt_srand(99);
        $first = $this->customer($this->baseService()->createCustomer()->getId());
        $firstNext = mt_rand();
        // the same seed makes the same address, which a shop takes only once
        $this->repository('customer')->delete([['id' => $first->getId()]], $this->context());
        mt_srand(99);
        $second = $this->customer($this->baseService()->createCustomer()->getId());
        $secondNext = mt_rand();

        static::assertSame($first->getFirstName() . ' ' . $first->getLastName(), $second->getFirstName() . ' ' . $second->getLastName());
        static::assertSame($first->getEmail(), $second->getEmail());
        static::assertSame($first->getCustomerNumber(), $second->getCustomerNumber());
        static::assertSame($first->getDefaultBillingAddress()?->getStreet(), $second->getDefaultBillingAddress()?->getStreet());
        static::assertSame($firstNext, $secondNext);
    }

    public function testANewSalesChannelShowsGermanTexts(): void
    {
        $salesChannel = $this->baseService()->createSalesChannel('Zweiter Kanal', 'http://zweiter-kanal.example');

        static::assertSame('de-DE', $this->fetchOne('SELECT s.iso FROM sales_channel_domain d INNER JOIN snippet_set s ON s.id = d.snippet_set_id WHERE d.sales_channel_id = UNHEX(?)', $salesChannel->getId()));
        static::assertSame($this->baseService()->getLanguages()['de'], $salesChannel->getLanguageId());
    }

    public function testCreateHomeElementsWriteTypePositionPayloadAndTexts(): void
    {
        $this->baseService()->createHomeElementAlert('Hinweis', 'Notice', 91);
        $this->baseService()->createHomeElementAlert('Warnung', 'Warning', 92, 'warning');
        $this->baseService()->createHomeElementContent('<p>Text</p>', '<p>Text en</p>', 93);
        $this->baseService()->createHomeElementProducts(['0123456789abcdef0123456789abcdef'], 94);

        $alert = $this->element(91);
        static::assertSame('alert', $alert->getType());
        static::assertSame(['type' => 'info'], $alert->getPayload());
        static::assertSame(['content' => 'Hinweis'], $this->elementText($alert->getId(), 'de'));
        static::assertSame(['content' => 'Notice'], $this->elementText($alert->getId(), 'en'));
        static::assertSame(['type' => 'warning'], $this->element(92)->getPayload());
        static::assertSame('content', $this->element(93)->getType());
        static::assertSame([], $this->element(93)->getPayload());
        static::assertSame(['content' => '<p>Text en</p>'], $this->elementText($this->element(93)->getId(), 'en'));
        static::assertSame('products', $this->element(94)->getType());
        static::assertSame(['ids' => ['0123456789abcdef0123456789abcdef']], $this->element(94)->getPayload());
        static::assertSame([], $this->elementText($this->element(94)->getId(), 'de'));
    }

    public function testParseSqlReplacesLanguagesAndProductNumbers(): void
    {
        $languages = $this->baseService()->getLanguages();
        $product = $this->fetchOne("SELECT LOWER(HEX(id)) FROM product WHERE product_number = 'SWDEMO10001'");

        $sql = $this->baseService()->parseSql('SELECT :language-de, :language-en, :product-SWDEMO10001');

        static::assertSame('SELECT 0x' . $languages['de'] . ', 0x' . $languages['en'] . ', 0x' . $product, $sql);
    }

    public function testParseArrayReplacesInEveryLevelAndKeepsOtherValues(): void
    {
        $languages = $this->baseService()->getLanguages();
        $ten = $this->fetchOne("SELECT LOWER(HEX(id)) FROM product WHERE product_number = 'SWDEMO10005.10'");
        $one = $this->fetchOne("SELECT LOWER(HEX(id)) FROM product WHERE product_number = 'SWDEMO10005.1'");

        $parsed = $this->baseService()->parseArray([
            'products' => ['product-SWDEMO10005.10', 'product-SWDEMO10005.1'],
            'language' => ['id' => 'language-en'],
            'quantity' => 5,
            'active' => true,
            'text' => 'no placeholder',
        ]);

        static::assertSame([
            'products' => [$ten, $one],
            'language' => ['id' => $languages['en']],
            'quantity' => 5,
            'active' => true,
            'text' => 'no placeholder',
        ], $parsed);
    }

    public function testCreateCustomerMakesAPrivateCustomerWithAGermanAddress(): void
    {
        $customer = $this->customer($this->baseService()->createCustomer()->getId());

        static::assertTrue($customer->getActive());
        static::assertFalse($customer->getGuest());
        static::assertSame('private', $customer->getAccountType());
        static::assertNull($customer->getBoundSalesChannelId());
        static::assertSame($this->baseService()->getDefaultSalesChannel()->getId(), $customer->getSalesChannelId());
        static::assertSame($customer->getDefaultBillingAddressId(), $customer->getDefaultShippingAddressId());
        static::assertSame('DE', $customer->getDefaultBillingAddress()?->getCountry()?->getIso());
        static::assertMatchesRegularExpression('/^[a-z]+\.[a-z]+-[0-9a-f]{8}@[a-z]+\.[a-z]+$/', $customer->getEmail());
        static::assertGreaterThanOrEqual(10000, (int) $customer->getCustomerNumber());
        static::assertLessThanOrEqual(20000, (int) $customer->getCustomerNumber());
    }

    public function testCreateCustomerBindsToTheGivenSalesChannel(): void
    {
        $salesChannel = $this->baseService()->createSalesChannel('Zweiter Kanal', 'http://zweiter-kanal.example');

        $customer = $this->baseService()->createCustomer($salesChannel);

        static::assertSame($salesChannel->getId(), $customer->getBoundSalesChannelId());
        static::assertSame($salesChannel->getId(), $customer->getSalesChannelId());
    }

    public function testCreateSalesChannelTakesOverTheVisibilitiesOfTheStorefront(): void
    {
        $default = $this->baseService()->getDefaultSalesChannel();

        $salesChannel = $this->baseService()->createSalesChannel('Zweiter Kanal', 'http://zweiter-kanal.example');

        static::assertSame('Zweiter Kanal', $salesChannel->getName());
        static::assertSame('http://zweiter-kanal.example', $this->fetchOne('SELECT url FROM sales_channel_domain WHERE sales_channel_id = UNHEX(?)', $salesChannel->getId()));
        static::assertSame(
            $this->fetchOne('SELECT COUNT(*) FROM product_visibility WHERE sales_channel_id = UNHEX(?)', $default->getId()),
            $this->fetchOne('SELECT COUNT(*) FROM product_visibility WHERE sales_channel_id = UNHEX(?)', $salesChannel->getId()),
        );
        static::assertSame(
            $this->fetchOne('SELECT COUNT(*) FROM payment_method WHERE active = 1'),
            $this->fetchOne('SELECT COUNT(*) FROM sales_channel_payment_method WHERE sales_channel_id = UNHEX(?)', $salesChannel->getId()),
        );
    }

    public function testRegenerateSeoUrlsWritesTheUrlOfANewProduct(): void
    {
        $category = $this->baseService()->createCategory('Kategorie', 'Category');
        $product = $this->baseService()->createProduct('Produkt mit Adresse', 'Product with address', 'DVSNIT3', 10.0, 11.9, $category);

        $this->baseService()->regenerateSeoUrls();

        static::assertGreaterThan(0, (int) $this->fetchOne("SELECT COUNT(*) FROM seo_url WHERE foreign_key = UNHEX(?) AND route_name = 'frontend.detail.page'", $product->getId()));
    }

    private function localeOf(string $languageId): mixed
    {
        return $this->fetchOne('SELECT lo.code FROM language l INNER JOIN locale lo ON lo.id = l.locale_id WHERE l.id = UNHEX(?)', $languageId);
    }

    private function translation(string $entity, string $id, string $language, string $field): mixed
    {
        $languageId = $this->baseService()->getLanguages()[$language];

        return $this->fetchOne('SELECT `' . $field . '` FROM `' . $entity . '_translation` WHERE `' . $entity . '_id` = UNHEX(?) AND language_id = UNHEX(?)', $id, $languageId);
    }

    private function promotion(string $id): PromotionEntity
    {
        /** @var PromotionEntity $promotion */
        $promotion = $this->repository('promotion')->search((new Criteria([$id]))->addAssociations(['discounts', 'salesChannels']), $this->context())->first();

        return $promotion;
    }

    private function category(string $id): CategoryEntity
    {
        /** @var CategoryEntity $category */
        $category = $this->repository('category')->search(new Criteria([$id]), $this->context())->first();

        return $category;
    }

    private function product(string $id): ProductEntity
    {
        /** @var ProductEntity $product */
        $product = $this->repository('product')->search((new Criteria([$id]))->addAssociations(['media', 'cover', 'visibilities']), $this->context())->first();

        return $product;
    }

    private function customer(string $id): CustomerEntity
    {
        /** @var CustomerEntity $customer */
        $customer = $this->repository('customer')->search((new Criteria([$id]))->addAssociation('defaultBillingAddress.country'), $this->context())->first();

        return $customer;
    }

    private function element(int $position): HomeElementEntity
    {
        /** @var HomeElementEntity $element */
        $element = $this->repository('dvsn_demoshop_foundation_home_element')->search((new Criteria())->addFilter(new EqualsFilter('position', $position)), $this->context())->first();

        return $element;
    }

    /**
     * the translated payload of an element in one language
     *
     * @return array<string, mixed>
     */
    private function elementText(string $elementId, string $language): array
    {
        $json = $this->fetchOne(
            'SELECT translatable_payload FROM dvsn_demoshop_foundation_home_element_translation WHERE dvsn_demoshop_foundation_home_element_id = UNHEX(?) AND language_id = UNHEX(?)',
            $elementId,
            $this->baseService()->getLanguages()[$language],
        );

        return json_decode((string) $json, true, 512, \JSON_THROW_ON_ERROR);
    }
}
