<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Placeholder;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Service\Lookup\LanguageLookupServiceInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * placeholders are replaced inside strings, as many seed scripts write them into larger values. the longer product
 * numbers come first, so product-SW10 is replaced before product-SW1 could match its beginning.
 */
class PlaceholderPatcherService implements PlaceholderPatcherServiceInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LanguageLookupServiceInterface $languageLookupService,
    ) {
    }

    public function patchArray(array $payload, Context $context): array
    {
        return $this->patchLevel($payload, $this->replacements('', '', $context));
    }

    public function patchSql(string $query, Context $context): string
    {
        return strtr($query, $this->replacements(':', '0x', $context));
    }

    /**
     * @param array<mixed> $payload
     * @param array<string, string> $replacements
     *
     * @return array<mixed>
     */
    private function patchLevel(array $payload, array $replacements): array
    {
        foreach ($payload as $key => $value) {
            if (\is_array($value)) {
                $payload[$key] = $this->patchLevel($value, $replacements);
            } elseif (\is_string($value)) {
                $payload[$key] = strtr($value, $replacements);
            }
        }

        return $payload;
    }

    /**
     * placeholder to id, with the given prefixes before placeholder and id
     *
     * @return array<string, string>
     */
    private function replacements(string $placeholderPrefix, string $idPrefix, Context $context): array
    {
        $languages = $this->languageLookupService->getPair($context);
        $replacements = [
            $placeholderPrefix . 'language-de' => $idPrefix . $languages->getGermanId(),
            $placeholderPrefix . 'language-en' => $idPrefix . $languages->getEnglishId(),
        ];

        // sql: the number and id of every product of the live version in one list; the DAL would load every product
        $products = $this->connection->fetchAllKeyValue(
            'SELECT product_number, LOWER(HEX(id)) FROM product WHERE version_id = :version',
            ['version' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION)],
        );

        foreach ($products as $number => $id) {
            $replacements[$placeholderPrefix . 'product-' . $number] = $idPrefix . $id;
        }

        return $replacements;
    }
}
