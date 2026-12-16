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
 * runs when the plugin is deactivated: deactivate() of every processor.
 */
class Deactivate extends Helper\AbstractLifecycle
{
    public function deactivate(Context $context): void
    {
        foreach ($this->getProcessors() as $processor) {
            $processor->deactivate($context);
        }
    }
}
