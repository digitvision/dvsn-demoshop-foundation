<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Content\Rule\RuleEntity;
use Shopware\Core\Framework\Context;

interface RuleLookupServiceInterface
{
    /**
     * the oldest rule with the condition "always valid"
     */
    public function getAlwaysValid(Context $context): RuleEntity;
}
