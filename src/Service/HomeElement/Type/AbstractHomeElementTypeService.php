<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement\Type;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementEntity;
use Dvsn\DemoshopFoundation\Service\HomeElement\HomeElementTypeServiceInterface;

/**
 * what every kind of element shares: values the element leaves out come from the kind
 */
abstract class AbstractHomeElementTypeService implements HomeElementTypeServiceInterface
{
    /**
     * @param array<string, mixed> $payload defaults of the payload that is the same in every language
     * @param array<string, mixed> $translatablePayload defaults of the payload of the language of the request
     */
    protected function applyDefaults(HomeElementEntity $element, array $payload, array $translatablePayload): void
    {
        $element->setPayload(array_merge($payload, $element->getPayload()));

        $translated = $element->getTranslated();
        $translated['translatablePayload'] = array_merge($translatablePayload, (array) ($translated['translatablePayload'] ?? []));
        $element->setTranslated($translated);
    }
}
