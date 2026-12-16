<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Random;

use Shopware\Core\Content\Rule\RuleEntity;
use Shopware\Core\Framework\Context;

interface RuleFinderServiceInterface
{
    /**
     * a rule of the shop
     */
    public function findRandom(Context $context): RuleEntity;
}
