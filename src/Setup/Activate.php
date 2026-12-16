<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup;

use Shopware\Core\Framework\Context;

/**
 * runs when the plugin is activated: activate() of every processor.
 */
class Activate extends Helper\AbstractLifecycle
{
    public function activate(Context $context): void
    {
        foreach ($this->getProcessors() as $processor) {
            $processor->activate($context);
        }
    }
}
