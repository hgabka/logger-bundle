<?php

namespace Hgabka\LoggerBundle\Helper;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\LoggerBundle\Entity\LogAction;
use Hgabka\LoggerBundle\Entity\LogColumn;
use Hgabka\LoggerBundle\Entity\LogLogin;
use Hgabka\LoggerBundle\Entity\Notify;
use Hgabka\LoggerBundle\Entity\NotifyCall;
use LogicException;

use function count;

/**
 * Deletes the rows of the log tables that are older than their retention time.
 */
class LogPurger
{
    /**
     * @param array{action?: null|int, column?: null|int, login?: null|int, exception?: null|int} $retention days; a missing or null one is kept forever
     */
    public function __construct(
        private readonly ManagerRegistry $doctrine,
        private readonly array $retention,
        private readonly int $batchSize = 1000,
    ) {
    }

    public function isConfigured(): bool
    {
        return [] !== array_filter($this->retention);
    }

    /**
     * The rows are deleted in batches, so that a big table is not locked for long.
     *
     * @throws LogicException
     *
     * @return array<string, int> the number of the deleted (with $dryRun: deletable) rows of each configured log
     */
    public function purge(bool $dryRun = false, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable();
        $result = [];

        if ($days = $this->retention['action'] ?? null) {
            $result['action'] = $this->purgeClass(LogAction::class, 'e.createdAt < :before', $this->before($now, $days), $dryRun);
        }

        if ($days = $this->retention['login'] ?? null) {
            $result['login'] = $this->purgeClass(LogLogin::class, 'e.createdAt < :before', $this->before($now, $days), $dryRun);
        }

        if ($days = $this->retention['column'] ?? null) {
            $result['column'] = $this->purgeClass(LogColumn::class, 'e.createdAt < :before', $this->before($now, $days), $dryRun);
        }

        if ($days = $this->retention['exception'] ?? null) {
            $before = $this->before($now, $days);
            // The calls first: an error is deleted only when none of its calls is left, and it has not happened since
            $result['exception_call'] = $this->purgeClass(NotifyCall::class, 'e.createdAt < :before', $before, $dryRun);
            $result['exception'] = $this->purgeClass(
                Notify::class,
                'e.updatedAt < :before AND NOT EXISTS (SELECT c.id FROM ' . NotifyCall::class . ' c WHERE c.notify = e AND c.createdAt >= :before)',
                $before,
                $dryRun
            );
        }

        return $result;
    }

    private function before(DateTimeImmutable $now, int $days): DateTimeImmutable
    {
        return $now->modify(sprintf('-%d days', $days));
    }

    /**
     * @param class-string $class
     *
     * @throws LogicException
     */
    private function purgeClass(string $class, string $where, DateTimeImmutable $before, bool $dryRun): int
    {
        $em = $this->doctrine->getManagerForClass($class);
        if (!$em instanceof EntityManagerInterface) {
            throw new LogicException(sprintf('There is no entity manager for %s.', $class));
        }

        if ($dryRun) {
            return (int) $em->createQuery(sprintf('SELECT COUNT(e.id) FROM %s e WHERE %s', $class, $where))
                ->setParameter('before', $before, 'datetime_immutable')
                ->getSingleScalarResult();
        }

        $select = $em->createQuery(sprintf('SELECT e.id FROM %s e WHERE %s ORDER BY e.id ASC', $class, $where))
            ->setParameter('before', $before, 'datetime_immutable')
            ->setMaxResults($this->batchSize);
        $delete = $em->createQuery(sprintf('DELETE FROM %s e WHERE e.id IN (:ids)', $class));
        $deleted = 0;

        do {
            $ids = $select->getSingleColumnResult();
            if ([] !== $ids) {
                $deleted += (int) $delete->setParameter('ids', $ids)->execute();
            }
        } while (count($ids) === $this->batchSize);

        return $deleted;
    }
}
