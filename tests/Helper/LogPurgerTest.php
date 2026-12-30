<?php

namespace Hgabka\LoggerBundle\Tests\Helper;

use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\LoggerBundle\Command\PurgeLogsCommand;
use Hgabka\LoggerBundle\Entity\LogAction;
use Hgabka\LoggerBundle\Entity\LogColumn;
use Hgabka\LoggerBundle\Entity\LogLogin;
use Hgabka\LoggerBundle\Entity\Notify;
use Hgabka\LoggerBundle\Entity\NotifyCall;
use Hgabka\LoggerBundle\Helper\LogPurger;
use Hgabka\UtilsBundle\Doctrine\Type\LongblobType;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

use function dirname;

/**
 * @coversNothing
 */
#[RequiresPhpExtension('pdo_sqlite')]
class LogPurgerTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        if (!Type::hasType(LongblobType::TYPE)) {
            Type::addType(LongblobType::TYPE, LongblobType::class);
        }

        $config = ORMSetup::createAttributeMetadataConfig([dirname(__DIR__, 2) . '/src/Entity'], true);
        $config->enableNativeLazyObjects(true);
        $this->em = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config);

        new SchemaTool($this->em)->createSchema(array_map(
            $this->em->getClassMetadata(...),
            [LogAction::class, LogColumn::class, LogLogin::class, Notify::class, NotifyCall::class]
        ));
    }

    public function testOldRowsAreDeletedInBatches(): void
    {
        foreach ([50, 40, 31, 20, 1] as $daysAgo) {
            $this->add(new LogAction(), $daysAgo);
            $this->add(new LogColumn(), $daysAgo);
        }
        $this->em->flush();

        $result = $this->purger(['action' => 30, 'column' => 10], 2)->purge();

        $this->assertSame(['action' => 3, 'column' => 4], $result);
        $this->assertSame(2, $this->countRows(LogAction::class));
        $this->assertSame(1, $this->countRows(LogColumn::class));
    }

    public function testLogWithoutRetentionIsKept(): void
    {
        $this->add(new LogAction(), 1000);
        $this->add(new LogColumn(), 1000);
        $this->em->flush();

        $this->assertSame(['column' => 1], $this->purger(['action' => null, 'column' => 30])->purge());
        $this->assertSame(1, $this->countRows(LogAction::class));
    }

    public function testErrorIsKeptWhileItHasRecentCalls(): void
    {
        $gone = new Notify();
        $recurring = new Notify();
        $this->add($gone, 100);
        $this->add($recurring, 100);
        foreach ([[$gone, 100], [$gone, 90], [$recurring, 100], [$recurring, 1]] as [$notify, $daysAgo]) {
            $call = new NotifyCall();
            $notify->addCall($call);
            $this->add($call, $daysAgo);
        }
        $this->em->flush();
        $recurringId = $recurring->getId();

        $purger = $this->purger(['exception' => 30]);
        $expected = ['exception_call' => 3, 'exception' => 1];

        $this->assertSame($expected, $purger->purge(true));
        $this->assertSame(4, $this->countRows(NotifyCall::class), 'A dry run deletes nothing');
        $this->assertSame($expected, $purger->purge());
        $this->assertSame(1, $this->countRows(NotifyCall::class));
        $this->assertSame([$recurringId], $this->em->createQuery('SELECT n.id FROM ' . Notify::class . ' n')->getSingleColumnResult());
    }

    public function testCommandWithoutRetentionDeletesNothing(): void
    {
        $this->add(new LogAction(), 1000);
        $this->em->flush();

        $tester = new CommandTester(new PurgeLogsCommand($this->purger(['action' => null])));

        $this->assertSame(0, $tester->execute([]));
        $this->assertStringContainsString('nothing is deleted', $tester->getDisplay());
        $this->assertSame(1, $this->countRows(LogAction::class));
    }

    public function testCommandReportsDryRun(): void
    {
        $this->add(new LogAction(), 1000);
        $this->em->flush();

        $tester = new CommandTester(new PurgeLogsCommand($this->purger(['action' => 30])));
        $tester->execute(['--dry-run' => true]);

        $this->assertStringContainsString('action: 1 would be deleted', $tester->getDisplay());
        $this->assertSame(1, $this->countRows(LogAction::class));
    }

    /**
     * @param array{action?: null|int, column?: null|int, exception?: null|int} $retention
     */
    private function purger(array $retention, int $batchSize = 1000): LogPurger
    {
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($this->em);

        return new LogPurger($registry, $retention, $batchSize);
    }

    private function add(LogAction|LogColumn|Notify|NotifyCall $row, int $daysAgo): void
    {
        $date = new DateTimeImmutable(sprintf('-%d days', $daysAgo));
        $row->setCreatedAt($date)->setUpdatedAt($date);
        $this->em->persist($row);
    }

    private function countRows(string $class): int
    {
        return (int) $this->em->createQuery('SELECT COUNT(e.id) FROM ' . $class . ' e')->getSingleScalarResult();
    }
}
