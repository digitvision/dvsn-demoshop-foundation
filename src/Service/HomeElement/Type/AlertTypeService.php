<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement\Type;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * a box of shopware with a kind (info, success, warning, danger) and HTML
 */
class AlertTypeService extends AbstractHomeElementTypeService
{
    public const NAME = 'alert';

    public function getName(): string
    {
        return self::NAME;
    }

    public function prepare(HomeElementEntity $element, SalesChannelContext $salesChannelContext): void
    {
        $this->applyDefaults($element, [], ['content' => '---']);
    }
}
