<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Helper;

use Dvsn\DemoshopFoundation\Setup\Processor\ProcessorInterface;
use Shopware\Core\Framework\Context;

/**
 * the base of every processor: each way does nothing until the processor brings something on it.
 */
abstract class AbstractProcessor implements ProcessorInterface
{
    public function install(Context $context): void
    {
    }

    public function update(string $previousVersion, Context $context): void
    {
    }

    public function activate(Context $context): void
    {
    }

    public function deactivate(Context $context): void
    {
    }

    public function uninstall(Context $context): void
    {
    }
}
