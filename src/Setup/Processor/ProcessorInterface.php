<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Processor;

use Shopware\Core\Framework\Context;

/**
 * one topic of the setup, the same in every plugin: a processor knows nothing of the plugin and brings the entries it is
 * given, which AbstractLifecycle takes from the data holder of the topic; every entry names in since the version it came
 * with. Install calls install() of every processor on an
 * installation, which creates the entries of the first version (since Update::INSTALLATION) where they are missing.
 * Update calls update() right after it with the version Update::INSTALLATION and on every update with the version the
 * shop had before; it creates the entries whose since is later, where they are missing. Activate and Deactivate call
 * activate() and deactivate(), Uninstall calls uninstall() when the shop does not keep its data. shopware runs
 * install() and update() before the migrations, so no processor touches a table of the plugin there.
 */
interface ProcessorInterface
{
    public function install(Context $context): void;

    public function update(string $previousVersion, Context $context): void;

    public function activate(Context $context): void;

    public function deactivate(Context $context): void;

    public function uninstall(Context $context): void;
}
