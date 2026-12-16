<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\Content\HomeElement\Aggregate\HomeElementTranslation;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementEntity;
use Shopware\Core\Framework\DataAbstractionLayer\TranslationEntity;

/**
 * the translated payload of an element of the start page in one language
 */
class HomeElementTranslationEntity extends TranslationEntity
{
    /**
     * @var array<string, mixed>|null
     */
    protected ?array $translatablePayload = null;

    protected string $dvsnDemoshopFoundationHomeElementId;

    protected ?HomeElementEntity $dvsnDemoshopFoundationHomeElement = null;

    /**
     * @return array<string, mixed>|null
     */
    public function getTranslatablePayload(): ?array
    {
        return $this->translatablePayload;
    }

    /**
     * @param array<string, mixed>|null $translatablePayload
     */
    public function setTranslatablePayload(?array $translatablePayload): void
    {
        $this->translatablePayload = $translatablePayload;
    }

    public function getHomeElementId(): string
    {
        return $this->dvsnDemoshopFoundationHomeElementId;
    }

    public function getHomeElement(): ?HomeElementEntity
    {
        return $this->dvsnDemoshopFoundationHomeElement;
    }
}
