<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Helper;

use Shopware\Core\Defaults;

/**
 * texts by language group for the classes of the setup that hold the connection: an entry lists its texts for de and
 * en, the german ones go to every language whose translation code starts with "de-" and the english ones to every
 * other, the texts of the default language also on the entry itself; the language group of the default language of the
 * shop is the one of texts that exist once, like the name of a flow. the languages are read once per class.
 */
trait TranslationTrait
{
    /**
     * @var array<string, 'de'|'en'>|null language id => language group
     */
    private ?array $languageGroups = null;

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function parseTranslations(array $data): array
    {
        $translations = [];

        foreach ($this->getLanguageGroups() as $languageId => $group) {
            $translation = $data['translations'][$group];

            if ($languageId === Defaults::LANGUAGE_SYSTEM) {
                $data = array_merge($data, $translation);
            }

            $translations[] = [...$translation, 'language' => ['id' => $languageId]];
        }

        $data['translations'] = $translations;

        return $data;
    }

    /**
     * @return 'de'|'en'
     */
    protected function getDefaultLanguageGroup(): string
    {
        return $this->getLanguageGroups()[Defaults::LANGUAGE_SYSTEM] ?? 'en';
    }

    /**
     * @return array<string, 'de'|'en'> language id => language group
     */
    private function getLanguageGroups(): array
    {
        if ($this->languageGroups === null) {
            $codes = $this->connection->fetchAllKeyValue(
                'SELECT LOWER(HEX(`language`.`id`)), `locale`.`code` FROM `language` INNER JOIN `locale` ON `locale`.`id` = `language`.`translation_code_id`'
            );
            $this->languageGroups = array_map(static fn (mixed $code): string => str_starts_with((string) $code, 'de-') ? 'de' : 'en', $codes);
        }

        return $this->languageGroups;
    }
}
