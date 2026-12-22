<?php

namespace Hgabka\LoggerBundle\EventListener;

use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\MappingException;
use Gedmo\Exception\UnsupportedObjectManagerException;
use Hgabka\LoggerBundle\Helper\LoggableEntityInterface;
use Hgabka\LoggerBundle\Logger\ColumnLogger;
use InvalidArgumentException;
use RuntimeException;

readonly class ColumnLogListener
{
    /**
     * ColumnLogListener constructor.
     */
    public function __construct(protected ColumnLogger $columnLogger)
    {
    }

    /**
     * @throws MappingException
     * @throws UnsupportedObjectManagerException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function onFlush(OnFlushEventArgs $eventArgs): void
    {
        $em = $eventArgs->getObjectManager();
        $uow = $em->getUnitOfWork();

        foreach ($uow->getScheduledEntityInsertions() as $entity) {
            if ($entity instanceof LoggableEntityInterface) {
                $changeSet = $uow->getEntityChangeSet($entity);

                $logs = $this->columnLogger->logColumns($entity, ColumnLogger::MOD_TYPE_INSERT, $em, $changeSet);
                foreach ($logs as $log) {
                    $em->persist($log);
                    $uow->computeChangeSet($em->getClassMetadata($log::class), $log);
                }
            }
        }

        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            if ($entity instanceof LoggableEntityInterface) {
                $changeSet = $uow->getEntityChangeSet($entity);

                $logs = $this->columnLogger->logColumns($entity, ColumnLogger::MOD_TYPE_UPDATE, $em, $changeSet);
                foreach ($logs as $log) {
                    $em->persist($log);
                    $uow->computeChangeSet($em->getClassMetadata($log::class), $log);
                }
            }
        }

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            if ($entity instanceof LoggableEntityInterface) {
                $logs = $this->columnLogger->logColumns($entity, ColumnLogger::MOD_TYPE_DELETE, $em);
                foreach ($logs as $log) {
                    $em->persist($log);
                    $uow->computeChangeSet($em->getClassMetadata($log::class), $log);
                }
            }
        }
    }
}
