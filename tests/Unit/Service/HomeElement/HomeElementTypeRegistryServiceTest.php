<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\HomeElement;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementEntity;
use Dvsn\DemoshopFoundation\Service\HomeElement\HomeElementTypeRegistryService;
use Dvsn\DemoshopFoundation\Service\HomeElement\Type\AlertTypeService;
use Dvsn\DemoshopFoundation\Service\HomeElement\Type\ContentTypeService;
use PHPUnit\Framework\TestCase;

/**
 * the kinds of elements of the start page by their name, and what each fills in
 */
class HomeElementTypeRegistryServiceTest extends TestCase
{
    public function testTheRegistryGivesTheKindByItsName(): void
    {
        $registry = new HomeElementTypeRegistryService([new AlertTypeService(), new ContentTypeService()]);

        static::assertInstanceOf(ContentTypeService::class, $registry->get('content'));
        static::assertInstanceOf(AlertTypeService::class, $registry->get('alert'));
    }

    public function testAnUnknownKindStopsTheStartPage(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('the start page knows no element of the type video');

        (new HomeElementTypeRegistryService([new AlertTypeService()]))->get('video');
    }

    public function testAnAlertWithoutTextShowsAPlaceholderAndKeepsItsKind(): void
    {
        $element = $this->element('alert', ['type' => 'warning'], null);

        (new AlertTypeService())->prepare($element, $this->createStub(\Shopware\Core\System\SalesChannel\SalesChannelContext::class));

        static::assertSame(['type' => 'warning'], $element->getPayload());
        static::assertSame(['content' => '---'], $element->getTranslated()['translatablePayload']);
    }

    public function testTheTextOfAnElementWinsOverThePlaceholder(): void
    {
        $element = $this->element('content', [], ['content' => '<p>Text</p>']);

        (new ContentTypeService())->prepare($element, $this->createStub(\Shopware\Core\System\SalesChannel\SalesChannelContext::class));

        static::assertSame(['content' => '<p>Text</p>'], $element->getTranslated()['translatablePayload']);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed>|null $translatablePayload
     */
    private function element(string $type, array $payload, ?array $translatablePayload): HomeElementEntity
    {
        $element = new HomeElementEntity();
        $element->setType($type);
        $element->setPayload($payload);
        $element->setTranslated(['translatablePayload' => $translatablePayload]);

        return $element;
    }
}
