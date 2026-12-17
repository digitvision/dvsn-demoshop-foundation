<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Subscriber\Core\Content\ImportExport\Event;

use Dvsn\DemoshopFoundation\Service\Lock\AdministratorGuardServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lock\LockedException;
use Shopware\Core\Content\ImportExport\Event\ImportExportBeforeImportRecordEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * an imported record that would change the login of the demo shop fails, the import goes on with the next one. the
 * record carries its final ID here, also when the profile finds existing records by another field.
 */
class ImportRecordSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly AdministratorGuardServiceInterface $administratorGuardService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ImportExportBeforeImportRecordEvent::class => 'onBeforeImportRecord',
        ];
    }

    public function onBeforeImportRecord(ImportExportBeforeImportRecordEvent $event): void
    {
        $record = $event->getRecord();
        $targetId = \is_string($record['id'] ?? null) ? $record['id'] : null;

        if ($this->administratorGuardService->changesAdministrator($targetId, $record, $event->getContext())) {
            throw LockedException::administrator();
        }
    }
}
