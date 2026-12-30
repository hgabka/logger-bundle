<?php

namespace Hgabka\LoggerBundle\DependencyInjection;

use RuntimeException;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
readonly class Configuration implements ConfigurationInterface
{
    public function __construct(private ContainerBuilder $container)
    {
    }

    /**
     * {@inheritdoc}
     *
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hgabka_logger');
        $rootNode = $treeBuilder->getRootNode();
        $logsDir = $this->container->getParameter('kernel.logs_dir');
        $logPath = (is_string($logsDir) ? $logsDir : '') . '/exception';

        $rootNode
            ->children()
                ->arrayNode('notifier')
                    ->addDefaultsIfNotSet()
                    ->children()
                          ->arrayNode('mails')
                          ->addDefaultsIfNotSet()
                              ->children()
                                  ->enumNode('enabled')->values(['always', 'prod', 'debug', 'never'])->defaultValue('prod')->end()
                                  ->scalarNode('from_mail')->defaultValue('info@hgabka.eu')->end()
                                  ->scalarNode('from_name')->defaultValue('hgLoggerBundle')->end()
                                  ->scalarNode('return_path')->defaultNull()->end()
                                  ->scalarNode('subject')->defaultValue('Exception a(z) [host] oldalon')->end()
                                  ->arrayNode('recipients')
                                      ->prototype('scalar')->end()
                                  ->end()
                                  ->booleanNode('send_only_if_new')->defaultFalse()->end()
                                  ->scalarNode('send_404')->defaultTrue()->end()
                                  ->booleanNode('dump_server')->defaultFalse()->end()
                              ->end()
                          ->end()
                          ->arrayNode('logging')
                          ->addDefaultsIfNotSet()
                              ->children()
                                  ->enumNode('enabled')->values(['always', 'prod', 'debug', 'never'])->defaultValue('prod')->end()
                                  ->arrayNode('type')
                                  ->addDefaultsIfNotSet()
                                  ->beforeNormalization()
                                      ->ifString()
                                      ->then(static function ($v) { return ['debug' => $v, 'prod' => $v]; })
                                  ->end()
                                      ->children()
                                          ->enumNode('debug')->values(['file', 'database', 'both', 'none'])->defaultValue('none')->end()
                                          ->enumNode('prod')->values(['file', 'database', 'both', 'none'])->defaultValue('both')->end()
                                      ->end()
                                  ->end()
                                  ->scalarNode('log_path')->defaultValue($logPath)->end()
                                  ->booleanNode('log_404')->defaultTrue()->end()
                                  ->booleanNode('dump_server')->defaultTrue()->end()
                              ->end()
                          ->end()
                    ->end()
                ->end()

                ->arrayNode('action_logger')
                ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('common_identifier')->defaultValue('symfony')->end()
                        ->scalarNode('translation_domain')->defaultValue('logger')->end()
                        ->enumNode('enabled')->values(['always', 'prod', 'debug', 'never'])->defaultValue('prod')->end()
                        ->booleanNode('log_request_data')->defaultTrue()->end()
                    ->end()
                ->end()
                ->arrayNode('column_logger')
                ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('translation_domain')->defaultValue('logger')->end()
                        ->scalarNode('common_identifier')->defaultValue('symfony')->end()
                        ->enumNode('enabled')->values(['always', 'prod', 'debug', 'never'])->defaultValue('prod')->end()
                        ->booleanNode('log_request_data')->defaultTrue()->end()
                    ->end()
                ->end()
                ->arrayNode('admin')
                ->info('Read-only lists of the logs in the Sonata admin')
                ->canBeEnabled()
                ->end()
                ->arrayNode('login_log')
                ->info('Log of the logins, failed logins, logouts and impersonations')
                ->canBeEnabled()
                    ->children()
                        ->arrayNode('firewalls')
                            ->scalarPrototype()->end()
                            ->defaultValue(['admin'])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('restricted_roles')
                    ->info('The rows of the users having one of these roles are only listed for users with that role; the strongest first')
                    ->scalarPrototype()->end()
                    ->defaultValue(['ROLE_SUPER_ADMIN'])
                ->end()
                ->arrayNode('retention')
                ->info('Days the rows of a log are kept by hgabka:logger:purge; empty: forever')
                ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('action')->min(1)->defaultNull()->beforeNormalization()->ifNull()->thenUnset()->end()->end()
                        ->integerNode('login')->min(1)->defaultNull()->beforeNormalization()->ifNull()->thenUnset()->end()->end()
                        ->integerNode('column')->min(1)->defaultNull()->beforeNormalization()->ifNull()->thenUnset()->end()->end()
                        ->integerNode('exception')->min(1)->defaultNull()->beforeNormalization()->ifNull()->thenUnset()->end()->end()
                    ->end()
                ->end()
             ->end()
        ;

        return $treeBuilder;
    }
}
