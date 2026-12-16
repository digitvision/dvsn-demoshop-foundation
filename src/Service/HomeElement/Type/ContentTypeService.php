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
 * free HTML; --timestamp-- in it becomes the time of the request
 */
class ContentTypeService extends AbstractHomeElementTypeService
{
    public const NAME = 'content';

    public function getName(): string
    {
        return self::NAME;
    }

    public function prepare(HomeElementEntity $element, SalesChannelContext $salesChannelContext): void
    {
        $this->applyDefaults($element, [], ['content' => '---']);
    }
}
