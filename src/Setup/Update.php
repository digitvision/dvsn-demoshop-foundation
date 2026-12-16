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
 * runs on an installation with the version INSTALLATION, right after Install, and on every update with the version the
 * shop had before: update() of every processor, which holds one block per version.
 */
class Update extends Helper\AbstractLifecycle
{
    // the version before an installation, and the since of every entry of the first version
    final public const INSTALLATION = '0.0.0';

    public function update(string $previousVersion, Context $context): void
    {
        foreach ($this->getProcessors() as $processor) {
            $processor->update($previousVersion, $context);
        }
    }
}
