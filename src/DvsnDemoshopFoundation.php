<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\DependencyInjection\Compiler\ExtensionManagementPass;
use Dvsn\DemoshopFoundation\DependencyInjection\Compiler\MediaUrlValidationPass;
use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\ActivateContext;
use Shopware\Core\Framework\Plugin\Context\DeactivateContext;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class DvsnDemoshopFoundation extends Plugin
{
    public function build(ContainerBuilder $container): void
    {
        $container->setParameter('dvsn.demoshop_foundation.path', $this->getPath());
        $container->addCompilerPass(new ExtensionManagementPass());
        $container->addCompilerPass(new MediaUrlValidationPass());
        parent::build($container);
    }

    public function install(InstallContext $installContext): void
    {
        $installer = new Setup\Install(
            $this->container->get(Connection::class),
            $this->container->get('custom_field_set.repository'),
            $this->container->get('number_range.repository'),
            $this->container->get('document_type.repository'),
            $this->container->get('document_base_config.repository'),
            $this->container->get('media.repository'),
            $this->container->get('mail_template.repository'),
            $this->container->get('flow.repository'),
            $this->container->get('promotion.repository'),
            $this->container->get('import_export_profile.repository'),
            $this->container->get(FileSaver::class),
            $this->container->get(SystemConfigService::class),
            $this->container->get('category.repository'),
            $this->container->get('sales_channel.repository'),
            $this->container->get('snippet_set.repository'),
            $this->container->get('language.repository'),
            $this->container->get('user.repository'),
            $this->container->get('customer.repository'),
            $this->container->get('customer_group.repository'),
            $this->container->get('salutation.repository'),
            $this->container->get('country.repository'),
            $this->getPath(),
            $this->getName()
        );
        $installer->install($installContext->getContext());

        $updater = new Setup\Update(
            $this->container->get(Connection::class),
            $this->container->get('custom_field_set.repository'),
            $this->container->get('number_range.repository'),
            $this->container->get('document_type.repository'),
            $this->container->get('document_base_config.repository'),
            $this->container->get('media.repository'),
            $this->container->get('mail_template.repository'),
            $this->container->get('flow.repository'),
            $this->container->get('promotion.repository'),
            $this->container->get('import_export_profile.repository'),
            $this->container->get(FileSaver::class),
            $this->container->get(SystemConfigService::class),
            $this->container->get('category.repository'),
            $this->container->get('sales_channel.repository'),
            $this->container->get('snippet_set.repository'),
            $this->container->get('language.repository'),
            $this->container->get('user.repository'),
            $this->container->get('customer.repository'),
            $this->container->get('customer_group.repository'),
            $this->container->get('salutation.repository'),
            $this->container->get('country.repository'),
            $this->getPath(),
            $this->getName()
        );
        $updater->update(Setup\Update::INSTALLATION, $installContext->getContext());
    }

    public function update(UpdateContext $updateContext): void
    {
        $updater = new Setup\Update(
            $this->container->get(Connection::class),
            $this->container->get('custom_field_set.repository'),
            $this->container->get('number_range.repository'),
            $this->container->get('document_type.repository'),
            $this->container->get('document_base_config.repository'),
            $this->container->get('media.repository'),
            $this->container->get('mail_template.repository'),
            $this->container->get('flow.repository'),
            $this->container->get('promotion.repository'),
            $this->container->get('import_export_profile.repository'),
            $this->container->get(FileSaver::class),
            $this->container->get(SystemConfigService::class),
            $this->container->get('category.repository'),
            $this->container->get('sales_channel.repository'),
            $this->container->get('snippet_set.repository'),
            $this->container->get('language.repository'),
            $this->container->get('user.repository'),
            $this->container->get('customer.repository'),
            $this->container->get('customer_group.repository'),
            $this->container->get('salutation.repository'),
            $this->container->get('country.repository'),
            $this->getPath(),
            $this->getName()
        );
        $updater->update($updateContext->getCurrentPluginVersion(), $updateContext->getContext());
    }

    public function activate(ActivateContext $activateContext): void
    {
        $activator = new Setup\Activate(
            $this->container->get(Connection::class),
            $this->container->get('custom_field_set.repository'),
            $this->container->get('number_range.repository'),
            $this->container->get('document_type.repository'),
            $this->container->get('document_base_config.repository'),
            $this->container->get('media.repository'),
            $this->container->get('mail_template.repository'),
            $this->container->get('flow.repository'),
            $this->container->get('promotion.repository'),
            $this->container->get('import_export_profile.repository'),
            $this->container->get(FileSaver::class),
            $this->container->get(SystemConfigService::class),
            $this->container->get('category.repository'),
            $this->container->get('sales_channel.repository'),
            $this->container->get('snippet_set.repository'),
            $this->container->get('language.repository'),
            $this->container->get('user.repository'),
            $this->container->get('customer.repository'),
            $this->container->get('customer_group.repository'),
            $this->container->get('salutation.repository'),
            $this->container->get('country.repository'),
            $this->getPath(),
            $this->getName()
        );
        $activator->activate($activateContext->getContext());
    }

    public function deactivate(DeactivateContext $deactivateContext): void
    {
        $deactivator = new Setup\Deactivate(
            $this->container->get(Connection::class),
            $this->container->get('custom_field_set.repository'),
            $this->container->get('number_range.repository'),
            $this->container->get('document_type.repository'),
            $this->container->get('document_base_config.repository'),
            $this->container->get('media.repository'),
            $this->container->get('mail_template.repository'),
            $this->container->get('flow.repository'),
            $this->container->get('promotion.repository'),
            $this->container->get('import_export_profile.repository'),
            $this->container->get(FileSaver::class),
            $this->container->get(SystemConfigService::class),
            $this->container->get('category.repository'),
            $this->container->get('sales_channel.repository'),
            $this->container->get('snippet_set.repository'),
            $this->container->get('language.repository'),
            $this->container->get('user.repository'),
            $this->container->get('customer.repository'),
            $this->container->get('customer_group.repository'),
            $this->container->get('salutation.repository'),
            $this->container->get('country.repository'),
            $this->getPath(),
            $this->getName()
        );
        $deactivator->deactivate($deactivateContext->getContext());
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        $uninstaller = new Setup\Uninstall(
            $this->container->get(Connection::class),
            $this->container->get('custom_field_set.repository'),
            $this->container->get('number_range.repository'),
            $this->container->get('document_type.repository'),
            $this->container->get('document_base_config.repository'),
            $this->container->get('media.repository'),
            $this->container->get('mail_template.repository'),
            $this->container->get('flow.repository'),
            $this->container->get('promotion.repository'),
            $this->container->get('import_export_profile.repository'),
            $this->container->get(FileSaver::class),
            $this->container->get(SystemConfigService::class),
            $this->container->get('category.repository'),
            $this->container->get('sales_channel.repository'),
            $this->container->get('snippet_set.repository'),
            $this->container->get('language.repository'),
            $this->container->get('user.repository'),
            $this->container->get('customer.repository'),
            $this->container->get('customer_group.repository'),
            $this->container->get('salutation.repository'),
            $this->container->get('country.repository'),
            $this->getPath(),
            $this->getName()
        );
        $uninstaller->uninstall($uninstallContext);
    }
}
