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
 * runs only on an installation: install() of every processor, then the plugin runs Update with the version
 * Update::INSTALLATION.
 */
class Install extends Helper\AbstractLifecycle
{
    public function install(Context $context): void
    {
        foreach ($this->getProcessors() as $processor) {
            $processor->install($context);
        }
    }
}
