<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Core;

use Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer\AbstractWriteProtectionExtension;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\EntityProtectionCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\WriteProtection;

class WriteProtectionExtensionTest extends TestCase
{
    private const ENTITIES = [
        'app',
        'app_action_button',
        'app_cms_block',
        'app_flow_action',
        'app_payment_method',
        'app_script_condition',
        'app_template',
        'integration',
        'integration_role',
        'plugin',
        'script',
        'system_config',
        'webhook',
    ];

    /**
     * entities that seed scripts write with the source of an administrator
     */
    private const USER_SCOPE = [
        'integration',
    ];

    public function testEveryProtectedEntityHasExactlyOneExtensionAndTheAdminApiNeverWritesIt(): void
    {
        $entities = [];
        foreach ($this->extensions() as $extension) {
            $protections = new EntityProtectionCollection();
            $extension->extendProtections($protections);
            $protection = $protections->get(WriteProtection::class);
            $entity = $extension->getEntityName();

            static::assertInstanceOf(WriteProtection::class, $protection, $extension::class);
            static::assertTrue($protection->isAllowed(Context::SYSTEM_SCOPE), $entity);
            static::assertSame(\in_array($entity, self::USER_SCOPE, true), $protection->isAllowed(Context::USER_SCOPE), $entity);
            static::assertFalse($protection->isAllowed(Context::CRUD_API_SCOPE), $entity);
            $entities[] = $entity;
        }
        sort($entities);

        static::assertSame(self::ENTITIES, $entities);
    }

    public function testEveryExtensionIsRegistered(): void
    {
        $xml = (string) file_get_contents(\dirname(__DIR__, 3) . '/src/Resources/config/services/entity-extension.xml');

        foreach ($this->extensions() as $extension) {
            static::assertStringContainsString('<service id="' . $extension::class . '">', $xml);
        }
        static::assertSame(\count(self::ENTITIES), substr_count($xml, '<tag name="shopware.entity.extension"/>'));
    }

    /**
     * @return list<AbstractWriteProtectionExtension>
     */
    private function extensions(): array
    {
        $source = \dirname(__DIR__, 3) . '/src/Core';
        $extensions = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!str_ends_with($file->getFilename(), 'Extension.php') || str_starts_with($file->getFilename(), 'Abstract')) {
                continue;
            }
            $class = 'Dvsn\\DemoshopFoundation\\Core\\' . str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), \strlen($source) + 1));
            $extension = new $class();
            static::assertInstanceOf(AbstractWriteProtectionExtension::class, $extension);
            $extensions[] = $extension;
        }

        return $extensions;
    }
}
