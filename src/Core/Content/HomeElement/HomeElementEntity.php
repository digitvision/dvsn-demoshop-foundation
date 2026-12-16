<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\Content\HomeElement;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\Aggregate\HomeElementTranslation\HomeElementTranslationCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

/**
 * one element of the start page: its type says how it renders, the payload holds what is the same in every language,
 * the translated payload what is not
 */
class HomeElementEntity extends Entity
{
    use EntityIdTrait;

    protected int $position;

    protected string $type;

    /**
     * @var array<string, mixed>
     */
    protected array $payload = [];

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $translatablePayload = null;

    protected ?HomeElementTranslationCollection $translations = null;

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function setPayload(array $payload): void
    {
        $this->payload = $payload;
    }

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

    public function getTranslations(): ?HomeElementTranslationCollection
    {
        return $this->translations;
    }

    public function setTranslations(HomeElementTranslationCollection $translations): void
    {
        $this->translations = $translations;
    }
}
