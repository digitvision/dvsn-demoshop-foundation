<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Processor;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Dvsn\DemoshopFoundation\Setup\Helper\AbstractProcessor;
use Dvsn\DemoshopFoundation\Setup\Helper\DatabaseTrait;
use Dvsn\DemoshopFoundation\Setup\Update;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\CustomField\Aggregate\CustomFieldSet\CustomFieldSetCollection;

/**
 * the custom field sets it is given, with their fields and relations. a set and a field are found by their id, otherwise
 * by their name, and keep the id they have in the shop. every set and every field carries the version that brought it
 * or last changed it: the installation creates whatever is missing and writes over nothing; an update creates or writes
 * over exactly the sets and fields brought or changed after the version before, and deletes what the list of removed
 * entries names for a later version; whatever the shop deleted or changed elsewhere stays. the uninstall takes the
 * values of the fields out of the entities before the sets go.
 */
class CustomFieldProcessor extends AbstractProcessor
{
    use DatabaseTrait;

    /**
     * @param EntityRepository<CustomFieldSetCollection> $customFieldSetRepository
     * @param list<array<string, mixed>> $customFieldSets
     * @param list<array<string, mixed>> $removed
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $customFieldSetRepository,
        protected readonly array $customFieldSets,
        protected readonly array $removed = [],
    ) {
    }

    public function install(Context $context): void
    {
        $this->deliver(null, $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        // the installation runs right after install with its own version, install has delivered everything
        if ($previousVersion === Update::INSTALLATION) {
            return;
        }

        $this->deliver($previousVersion, $context);
        $this->remove($previousVersion);
    }

    public function uninstall(Context $context): void
    {
        if ($this->customFieldSets === []) {
            return;
        }

        $values = [];

        foreach ($this->customFieldSets as $set) {
            $entities = array_map(static fn (array $relation): string => (string) $relation['entityName'], $set['relations'] ?? []);
            $this->addValues($values, array_map(static fn (array $field): string => (string) $field['name'], $set['customFields'] ?? []), $entities);
        }

        foreach ($this->removed as $entry) {
            if (($entry['type'] ?? '') === 'field') {
                $this->addValues($values, [(string) $entry['name']], $this->getAllEntityNames((string) $entry['name']));
            }
        }

        $this->removeValues($values);

        // a set an older version created with an id of its own goes by its name
        $ids = [];
        foreach ($this->customFieldSets as $set) {
            if (($set['id'] ?? null) !== null) {
                $ids[] = (string) $set['id'];
            }
            $ids = array_merge($ids, $this->getSetIdsByName((string) $set['name']));
        }

        $ids = array_values(array_unique($ids));

        if ($ids !== []) {
            $this->customFieldSetRepository->delete(array_map(static fn (string $id): array => ['id' => $id], $ids), $context);
        }
    }

    /**
     * creates the sets and fields that are missing and, on an update, writes over the ones brought or changed after the
     * version before; null as version is the installation, which writes over nothing. everything goes to the shop in one
     * write, one entry per set.
     */
    private function deliver(?string $previousVersion, Context $context): void
    {
        $writes = [];

        foreach ($this->customFieldSets as $set) {
            $since = (string) $set['since'];
            $setDelivered = $previousVersion === null || version_compare($previousVersion, $since, '<');
            $fields = array_map(static fn (array $field): array => $field + ['since' => $since], $set['customFields'] ?? []);
            $shopSetId = $this->findSetId($set);

            if ($shopSetId === null) {
                $anyFieldDelivered = array_filter($fields, static fn (array $field): bool => $previousVersion === null || version_compare($previousVersion, (string) $field['since'], '<')) !== [];

                // a set the shop deleted comes back only when it or one of its fields is brought or changed again
                if ($setDelivered || $anyFieldDelivered) {
                    $writes[] = $this->withoutSince($set);
                }

                continue;
            }

            if ($setDelivered) {
                $writes[$shopSetId] = $this->getSetWrite($shopSetId, $set, $previousVersion === null) + ($writes[$shopSetId] ?? []);
            }

            foreach ($fields as $field) {
                if ($previousVersion !== null && !version_compare($previousVersion, (string) $field['since'], '<')) {
                    continue;
                }

                $fieldWrite = $this->getFieldWrite($shopSetId, $field, $previousVersion === null);

                if ($fieldWrite !== null) {
                    $writes[$fieldWrite['setId']] = ($writes[$fieldWrite['setId']] ?? ['id' => $fieldWrite['setId']]);
                    $writes[$fieldWrite['setId']]['customFields'][] = $fieldWrite['field'];
                }
            }
        }

        $writes = array_values(array_filter($writes, static fn (array $write): bool => \count($write) > 1 || !isset($write['id'])));

        if ($writes !== []) {
            $this->customFieldSetRepository->upsert($writes, $context);
        }
    }

    /**
     * on the installation only the missing relations, on an update also the values of the set itself.
     *
     * @param array<string, mixed> $set
     *
     * @return array<string, mixed>
     */
    private function getSetWrite(string $shopSetId, array $set, bool $createOnly): array
    {
        $entities = $this->getEntityNames($shopSetId);
        $relations = array_values(array_filter($set['relations'] ?? [], static fn (array $relation): bool => !\in_array($relation['entityName'], $entities, true)));

        $write = $createOnly ? [] : $this->getSetValues($set, $shopSetId);
        $write['id'] = $shopSetId;

        if ($relations !== []) {
            $write['relations'] = array_map(static fn (array $relation): array => ['entityName' => $relation['entityName']], $relations);
        }

        return $write;
    }

    /**
     * a missing field goes into the set as the shop has it; on an update an existing field is written over at its own id,
     * in its own set. on the installation an existing field stays.
     *
     * @param array<string, mixed> $field
     *
     * @return array{setId: string, field: array<string, mixed>}|null
     */
    private function getFieldWrite(string $shopSetId, array $field, bool $createOnly): ?array
    {
        $row = $this->findField($field);
        $values = $field;
        unset($values['since']);

        if (($values['id'] ?? null) === null) {
            unset($values['id']);
        }

        if ($row === null) {
            return ['setId' => $shopSetId, 'field' => $values];
        }

        if ($createOnly) {
            return null;
        }

        // shopware does not let the type of a field change, a field of another type is a new one
        unset($values['type']);
        $values['id'] = $row['id'];
        $values['config'] = $this->mergeConfig($row['config'], (array) ($field['config'] ?? []));

        return ['setId' => $row['setId'], 'field' => $values];
    }

    /**
     * deletes the entries of the list of removed entries that came after the version before: first the values (of a
     * field, of the fields of a set, of the fields of a set in the entity of a relation), then the fields, the relations
     * and the sets; a set only when no field of the shop is left in it.
     */
    private function remove(string $previousVersion): void
    {
        $values = [];
        $fields = [];
        $relations = [];
        $sets = [];

        foreach ($this->removed as $entry) {
            if (!version_compare($previousVersion, (string) $entry['since'], '<')) {
                continue;
            }

            $name = (string) $entry['name'];

            if (($entry['type'] ?? '') === 'field') {
                $this->addValues($values, [$name], $this->getAllEntityNames($name));
                $fields[] = $name;
            }

            if (($entry['type'] ?? '') === 'relation') {
                foreach ($this->getSetIdsByName($name) as $setId) {
                    $this->addValues($values, $this->getFieldNames($setId), [(string) $entry['entityName']]);
                    $relations[] = [$setId, (string) $entry['entityName']];
                }
            }

            if (($entry['type'] ?? '') === 'set') {
                foreach (array_map('strval', (array) ($entry['customFields'] ?? [])) as $fieldName) {
                    $this->addValues($values, [$fieldName], $this->getAllEntityNames($fieldName));
                    $fields[] = $fieldName;
                }
                $sets[] = $name;
            }
        }

        $this->removeValues($values);

        foreach ($fields as $name) {
            $row = $this->getFieldRow($name);

            if ($row !== null) {
                $this->deleteRows([['custom_field', 'id', $row['id']]]);
            }
        }

        foreach ($relations as [$setId, $entityName]) {
            $this->connection->createQueryBuilder()
                ->delete('custom_field_set_relation')
                ->where('set_id = :id')
                ->andWhere('entity_name = :entity')
                ->setParameter('id', Uuid::fromHexToBytes($setId))
                ->setParameter('entity', $entityName)
                ->executeStatement();
        }

        // fields the shop added to a set keep it
        foreach ($sets as $name) {
            foreach ($this->getSetIdsByName($name) as $setId) {
                if ($this->getFieldNames($setId) === []) {
                    $this->deleteRows([['custom_field_set', 'id', $setId]]);
                }
            }
        }
    }

    /**
     * every entity a set of the plugin relates to or related to, and the entities of the set the field lies in; the names
     * of the fields are unique, so their values can be taken out wherever they might lie.
     *
     * @return list<string>
     */
    private function getAllEntityNames(string $fieldName): array
    {
        $names = [];

        foreach ($this->customFieldSets as $set) {
            foreach ($set['relations'] ?? [] as $relation) {
                $names[] = (string) $relation['entityName'];
            }
        }

        foreach ($this->removed as $entry) {
            if (($entry['type'] ?? '') === 'relation') {
                $names[] = (string) $entry['entityName'];
            }
        }

        $row = $this->getFieldRow($fieldName);

        if ($row !== null) {
            $names = array_merge($names, $this->getEntityNames($row['setId']));
        }

        return array_values(array_unique($names));
    }

    /**
     * the fields whose values go, per entity.
     *
     * @param array<string, list<string>> $values
     * @param list<string> $fieldNames
     * @param list<string> $entityNames
     */
    private function addValues(array &$values, array $fieldNames, array $entityNames): void
    {
        foreach ($entityNames as $entityName) {
            $values[$entityName] = array_values(array_unique(array_merge($values[$entityName] ?? [], $fieldNames)));
        }
    }

    /**
     * the values lie in the table of the entity, like the order, or in its translation, like the product. one statement
     * per table takes every field out and touches only the rows that hold one of them; through the DAL every entity would
     * be loaded and written.
     *
     * @param array<string, list<string>> $values the fields whose values go, per entity
     */
    private function removeValues(array $values): void
    {
        foreach ($values as $entityName => $fieldNames) {
            if ($fieldNames === []) {
                continue;
            }

            $parameters = [];
            $remove = [];
            $contains = [];

            foreach ($fieldNames as $index => $fieldName) {
                $parameters['remove' . $index] = '$.' . $fieldName;
                $parameters['contains' . $index] = '$.' . $fieldName;
                $remove[] = ':remove' . $index;
                $contains[] = ':contains' . $index;
            }

            foreach ([(string) $entityName, $entityName . '_translation'] as $table) {
                try {
                    $this->connection->executeStatement(
                        'UPDATE ' . $this->quote($table) . ' SET `custom_fields` = JSON_REMOVE(`custom_fields`, ' . implode(', ', $remove) . ') WHERE JSON_CONTAINS_PATH(`custom_fields`, \'one\', ' . implode(', ', $contains) . ')',
                        $parameters
                    );
                } catch (DbalException) {
                    // the table is missing or keeps no custom fields
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $set
     */
    private function findSetId(array $set): ?string
    {
        if (($set['id'] ?? null) !== null && $this->exists('custom_field_set', (string) $set['id'])) {
            return (string) $set['id'];
        }

        return $this->getSetIdsByName((string) $set['name'])[0] ?? null;
    }

    /**
     * @param array<string, mixed> $field
     *
     * @return array{id: string, setId: string, config: array<string, mixed>}|null
     */
    private function findField(array $field): ?array
    {
        if (($field['id'] ?? null) !== null) {
            $row = $this->fetchFieldRow('id = :key', Uuid::fromHexToBytes((string) $field['id']));

            if ($row !== null) {
                return $row;
            }
        }

        return $this->getFieldRow((string) $field['name']);
    }

    /**
     * @return array{id: string, setId: string, config: array<string, mixed>}|null
     */
    private function getFieldRow(string $name): ?array
    {
        return $this->fetchFieldRow('name = :key', $name);
    }

    /**
     * @return array{id: string, setId: string, config: array<string, mixed>}|null
     */
    private function fetchFieldRow(string $where, string $key): ?array
    {
        $row = $this->connection->createQueryBuilder()
            ->select('LOWER(HEX(id)) AS id', 'LOWER(HEX(set_id)) AS setId', 'config')
            ->from('custom_field')
            ->where($where)
            ->setParameter('key', $key)
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        if ($row === false || $row['setId'] === null) {
            return null;
        }

        return ['id' => (string) $row['id'], 'setId' => (string) $row['setId'], 'config' => (array) json_decode((string) ($row['config'] ?? '[]'), true)];
    }

    /**
     * @return list<string> oldest first
     */
    private function getSetIdsByName(string $name): array
    {
        /** @var list<string> $ids */
        $ids = $this->connection->createQueryBuilder()
            ->select('LOWER(HEX(id))')
            ->from('custom_field_set')
            ->where('name = :name')
            ->orderBy('created_at')
            ->setParameter('name', $name)
            ->executeQuery()
            ->fetchFirstColumn();

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function getEntityNames(string $setId): array
    {
        /** @var list<string> $names */
        $names = $this->connection->createQueryBuilder()
            ->select('entity_name')
            ->from('custom_field_set_relation')
            ->where('set_id = :id')
            ->setParameter('id', Uuid::fromHexToBytes($setId))
            ->executeQuery()
            ->fetchFirstColumn();

        return $names;
    }

    /**
     * @return list<string>
     */
    private function getFieldNames(string $setId): array
    {
        /** @var list<string> $names */
        $names = $this->connection->createQueryBuilder()
            ->select('name')
            ->from('custom_field')
            ->where('set_id = :id')
            ->setParameter('id', Uuid::fromHexToBytes($setId))
            ->executeQuery()
            ->fetchFirstColumn();

        return $names;
    }

    /**
     * the values of the set itself, without its fields and relations; config keeps what the plugin does not bring.
     *
     * @param array<string, mixed> $set
     *
     * @return array<string, mixed>
     */
    private function getSetValues(array $set, string $shopSetId): array
    {
        $values = $set;
        unset($values['id'], $values['since'], $values['customFields'], $values['relations']);

        $config = $this->connection->createQueryBuilder()
            ->select('config')
            ->from('custom_field_set')
            ->where('id = :id')
            ->setParameter('id', Uuid::fromHexToBytes($shopSetId))
            ->executeQuery()
            ->fetchOne();

        $values['config'] = $this->mergeConfig((array) json_decode((string) ($config ?: '[]'), true), (array) ($set['config'] ?? []));

        return $values;
    }

    /**
     * the delivered keys win, a key the plugin does not bring stays; a map like the labels per language is merged key by
     * key, a list like the options of a select is replaced as a whole.
     *
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $delivered
     *
     * @return array<string, mixed>
     */
    private function mergeConfig(array $existing, array $delivered): array
    {
        foreach ($delivered as $key => $value) {
            $current = $existing[$key] ?? null;

            $existing[$key] = \is_array($value) && \is_array($current) && !array_is_list($value) && !array_is_list($current)
                ? $this->mergeConfig($current, $value)
                : $value;
        }

        return $existing;
    }

    /**
     * @param array<string, mixed> $set
     *
     * @return array<string, mixed>
     */
    private function withoutSince(array $set): array
    {
        unset($set['since']);

        if (($set['id'] ?? null) === null) {
            unset($set['id']);
        }

        $set['customFields'] = array_map(static function (array $field): array {
            unset($field['since']);

            if (($field['id'] ?? null) === null) {
                unset($field['id']);
            }

            return $field;
        }, $set['customFields'] ?? []);

        return $set;
    }
}
