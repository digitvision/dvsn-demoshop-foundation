<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Core\Content\HomeElement;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\Aggregate\HomeElementTranslation\HomeElementTranslationDefinition;
use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementDefinition;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\WriteProtection;

class HomeElementProtectionTest extends TestCase
{
    public function testOnlyTheSystemWritesTheStartPage(): void
    {
        foreach ([new HomeElementDefinition(), new HomeElementTranslationDefinition()] as $definition) {
            $protection = $definition->getProtections()->get(WriteProtection::class);

            static::assertInstanceOf(WriteProtection::class, $protection, $definition::class);
            static::assertTrue($protection->isAllowed(Context::SYSTEM_SCOPE));
            static::assertFalse($protection->isAllowed(Context::USER_SCOPE));
            static::assertFalse($protection->isAllowed(Context::CRUD_API_SCOPE));
        }
    }
}
