<?php

namespace Hgabka\LoggerBundle\Tests\DependencyInjection;

use Hgabka\LoggerBundle\Command\PurgeLogsCommand;
use Hgabka\LoggerBundle\DependencyInjection\HgabkaLoggerExtension;
use Hgabka\LoggerBundle\Helper\ExceptionNotifier;
use Hgabka\LoggerBundle\Helper\LogPurger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @coversNothing
 */
class ExtensionTest extends TestCase
{
    public function testConfigIsInjectedIntoServices(): void
    {
        $container = $this->load([
            'action_logger' => ['common_identifier' => 'shop', 'translation_domain' => 'acts', 'enabled' => 'always'],
            'column_logger' => ['common_identifier' => 'crm', 'enabled' => 'never'],
            'notifier' => ['logging' => ['log_path' => '/tmp/exc']],
        ]);

        $this->assertSame('/tmp/exc', $container->getDefinition('hgabka_logger.exception_logger')->getArgument(2));
        $this->assertSame(['shop', 'acts', 'always'], array_slice($container->getDefinition('hgabka_logger.action_logger')->getArguments(), 6, 3));
        $this->assertSame(['crm', 'logger', 'never'], array_slice($container->getDefinition('hgabka_logger.column_logger')->getArguments(), 6, 3));
    }

    public function testNotifierReceivesNotifierConfig(): void
    {
        $container = $this->load(['notifier' => ['mails' => ['enabled' => 'never']]]);

        $calls = $container->getDefinition(ExceptionNotifier::class)->getMethodCalls();
        $this->assertSame('setConfig', $calls[0][0]);
        $this->assertSame('never', $calls[0][1][0]['mails']['enabled']);
    }

    public function testRetentionIsEmptyByDefaultAndInjectedIntoThePurger(): void
    {
        $this->assertSame(
            ['action' => null, 'login' => null, 'column' => null, 'exception' => null],
            $this->load()->getDefinition(LogPurger::class)->getArgument(1)
        );
        $this->assertSame(
            ['column' => 180, 'action' => null, 'login' => null, 'exception' => null],
            $this->load(['retention' => ['action' => null, 'login' => null, 'column' => 180]])->getDefinition(LogPurger::class)->getArgument(1)
        );
    }

    public function testAdminsAreRegisteredOnlyWhenEnabled(): void
    {
        $this->assertFalse($this->load()->hasDefinition('hgabka_logger.admin.log_column'));

        $container = $this->load(['admin' => ['enabled' => true]]);
        foreach (['hgabka_logger.admin.log_column' => 'simple', 'hgabka_logger.admin.log_action' => 'simple', 'hgabka_logger.admin.log_exception' => 'default'] as $id => $pager) {
            $this->assertSame($pager, $container->getDefinition($id)->getTag('sonata.admin')[0]['pager_type']);
        }
    }

    public function testTheLoginAdminKnowsTheFirewalls(): void
    {
        $container = $this->load(['admin' => ['enabled' => true], 'login_log' => ['enabled' => true, 'firewalls' => ['admin', 'main']]]);

        $this->assertSame([['setFirewalls', [['admin', 'main']]]], $container->getDefinition('hgabka_logger.admin.log_login')->getMethodCalls());
    }

    public function testThePurgeCommandIsAutoconfigured(): void
    {
        // the tag with the name comes from #[AsCommand]; a bare console.command tag made hgabka/cron-bundle skip the job
        $definition = $this->load()->getDefinition(PurgeLogsCommand::class);

        $this->assertTrue($definition->isAutoconfigured());
        $this->assertFalse($definition->hasTag('console.command'));
    }

    public function testListenersAreTagged(): void
    {
        $container = $this->load();

        $this->assertArrayHasKey('kernel.event_listener', $container->getDefinition('hgabka_logger.exception_listener')->getTags());
        $this->assertArrayHasKey('doctrine.event_listener', $container->getDefinition('hgabka_logger.column_log_listener')->getTags());
        $this->assertArrayHasKey('kernel.event_subscriber', $container->getDefinition('hgabka_logger.action_log_subscriber')->getTags());
    }

    private function load(array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.logs_dir', '/var/logs');
        new HgabkaLoggerExtension()->load([$config], $container);

        return $container;
    }
}
