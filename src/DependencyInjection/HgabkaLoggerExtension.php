<?php

namespace Hgabka\LoggerBundle\DependencyInjection;

use Exception;
use Hgabka\LoggerBundle\Admin\LogActionAdmin;
use Hgabka\LoggerBundle\Admin\LogColumnAdmin;
use Hgabka\LoggerBundle\Admin\LogExceptionAdmin;
use Hgabka\LoggerBundle\Admin\LogLoginAdmin;
use Hgabka\LoggerBundle\Entity\LogAction;
use Hgabka\LoggerBundle\Entity\LogColumn;
use Hgabka\LoggerBundle\Entity\LogLogin;
use Hgabka\LoggerBundle\Entity\Notify;
use Hgabka\LoggerBundle\EventListener\LoginLogSubscriber;
use Hgabka\LoggerBundle\Helper\ExceptionNotifier;
use Hgabka\LoggerBundle\Helper\LogPurger;
use Hgabka\LoggerBundle\Helper\RoleRestriction;
use Hgabka\LoggerBundle\Logger\LoginLogger;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\DependencyInjection\Reference;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class HgabkaLoggerExtension extends Extension
{
    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration($container);
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $loggerDefinition = $container->getDefinition('hgabka_logger.exception_logger');
        $loggerDefinition->replaceArgument(2, $config['notifier']['logging']['log_path']);

        $columnLoggerDefinition = $container->getDefinition('hgabka_logger.column_logger');
        $columnLoggerDefinition->replaceArgument(6, $config['column_logger']['common_identifier']);
        $columnLoggerDefinition->replaceArgument(7, $config['column_logger']['translation_domain']);
        $columnLoggerDefinition->replaceArgument(8, $config['column_logger']['enabled']);
        $columnLoggerDefinition->replaceArgument(9, $config['column_logger']['log_request_data']);

        $actionLoggerDefinition = $container->getDefinition('hgabka_logger.action_logger');
        $actionLoggerDefinition->replaceArgument(6, $config['action_logger']['common_identifier']);
        $actionLoggerDefinition->replaceArgument(7, $config['action_logger']['translation_domain']);
        $actionLoggerDefinition->replaceArgument(8, $config['action_logger']['enabled']);
        $actionLoggerDefinition->replaceArgument(9, $config['action_logger']['log_request_data']);

        $container->getDefinition(RoleRestriction::class)->replaceArgument(2, array_values($config['restricted_roles']));

        if ($config['login_log']['enabled']) {
            $container->register(LoginLogger::class, LoginLogger::class)
                ->setArguments([new Reference('doctrine'), new Reference('request_stack'), new Reference(RoleRestriction::class)]);
            $container->register(LoginLogSubscriber::class, LoginLogSubscriber::class)
                ->setArguments([
                    new Reference(LoginLogger::class),
                    new Reference('translator'),
                    new Reference('security.token_storage'),
                    new Reference('security.firewall.map'),
                    new Reference('logger'),
                    array_values($config['login_log']['firewalls']),
                ])
                ->addTag('kernel.event_subscriber');
        }

        if ($config['admin']['enabled']) {
            $this->registerAdmins($container, $config['login_log']['enabled']);
            if ($config['login_log']['enabled']) {
                $container->getDefinition('hgabka_logger.admin.log_login')
                    ->addMethodCall('setFirewalls', [array_values($config['login_log']['firewalls'])]);
            }
        }

        $container->getDefinition(LogPurger::class)->replaceArgument(1, $config['retention']);

        $notifierDefinition = $container->getDefinition(ExceptionNotifier::class);
        $notifierDefinition->addMethodCall('setConfig', [$config['notifier']]);
    }

    /**
     * @throws LogicException
     */
    private function registerAdmins(ContainerBuilder $container, bool $loginLog): void
    {
        if (!class_exists(AbstractAdmin::class)) {
            throw new LogicException('hgabka_logger.admin needs sonata-project/doctrine-orm-admin-bundle.');
        }

        $admins = [
            'hgabka_logger.admin.log_column' => [LogColumnAdmin::class, LogColumn::class, 'hgabka_logger.admin.column.label', 'fa fa-history'],
            'hgabka_logger.admin.log_action' => [LogActionAdmin::class, LogAction::class, 'hgabka_logger.admin.action.label', 'fa fa-list-alt'],
            'hgabka_logger.admin.log_exception' => [LogExceptionAdmin::class, Notify::class, 'hgabka_logger.admin.exception.label', 'fa fa-bug'],
        ];
        if ($loginLog) {
            $admins['hgabka_logger.admin.log_login'] = [LogLoginAdmin::class, LogLogin::class, 'hgabka_logger.admin.login.label', 'fa fa-sign-in-alt'];
        }

        foreach ($admins as $id => [$class, $model, $label, $icon]) {
            $container->register($id, $class)
                ->setPublic(true)
                ->setAutowired(true)
                ->addTag('sonata.admin', [
                    'model_class' => $model,
                    'manager_type' => 'orm',
                    'group' => 'hgabka_logger.admin.group',
                    'label' => $label,
                    'icon' => sprintf('<i class="%s"></i>', $icon),
                    'translation_domain' => 'logger',
                    'label_translator_strategy' => 'sonata.admin.label.strategy.underscore',
                    // the errors are merged into few rows, which can be counted; the other logs can be huge
                    'pager_type' => Notify::class === $model ? 'default' : 'simple',
                ]);
        }
    }
}
