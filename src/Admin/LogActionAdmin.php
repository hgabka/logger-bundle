<?php

namespace Hgabka\LoggerBundle\Admin;

use Hgabka\LoggerBundle\Entity\LogAction;
use LogicException;
use Override;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\StringFilter;

/**
 * What the users did (logStart() and the events of the bundles).
 *
 * @extends AbstractLogAdmin<LogAction>
 */
class LogActionAdmin extends AbstractLogAdmin
{
    #[Override]
    public function toString(object $object): string
    {
        return mb_strimwidth((string) $object->getDescription(), 0, 80, '…');
    }

    #[Override]
    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'log/actions';
    }

    /**
     * The entities of the actions need not be loggable ones.
     */
    #[Override]
    protected function isOnlyLoggableOffered(): bool
    {
        return false;
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add('time', null, ['label' => 'hgabka_logger.admin.field.time', 'template' => '@HgabkaLogger/Admin/list_datetime.html.twig', 'sortable' => true, 'sort_field_mapping' => ['fieldName' => 'id'], 'sort_parent_association_mappings' => []])
            ->add('username', null, ['label' => 'hgabka_logger.admin.field.user', 'sortable' => false])
            ->add('description', null, ['label' => 'hgabka_logger.admin.field.description', 'sortable' => false])
            ->add('class', null, ['label' => 'hgabka_logger.admin.field.entity', 'sortable' => false, 'template' => '@HgabkaLogger/Admin/list_record.html.twig'])
            ->add('success', 'boolean', ['label' => 'hgabka_logger.admin.field.success', 'sortable' => false])
            ->add(ListMapper::NAME_ACTIONS, null, ['label' => 'hgabka_logger.admin.field.actions', 'actions' => ['show' => []]])
        ;
    }

    #[Override]
    protected function getTimeField(): string
    {
        return 'time';
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $this->addCommonFilters($filter);

        $filter->add('description', StringFilter::class, ['label' => 'hgabka_logger.admin.field.description']);
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->with('default', ['label' => 'hgabka_logger.admin.action.label'])
            ->add('time', null, ['label' => 'hgabka_logger.admin.field.time', 'template' => '@HgabkaLogger/Admin/show_datetime.html.twig'])
            ->add('endTime', null, ['label' => 'hgabka_logger.admin.field.end_time', 'template' => '@HgabkaLogger/Admin/show_datetime.html.twig'])
            ->add('username', null, ['label' => 'hgabka_logger.admin.field.user'])
            ->add('originalUsername', null, ['label' => 'hgabka_logger.admin.field.original_user'])
            ->add('description', null, ['label' => 'hgabka_logger.admin.field.description'])
            ->add('class', null, ['label' => 'hgabka_logger.admin.field.entity', 'template' => '@HgabkaLogger/Admin/show_record.html.twig'])
            ->add('success', 'boolean', ['label' => 'hgabka_logger.admin.field.success'])
            ->add('priority', null, ['label' => 'hgabka_logger.admin.field.priority'])
            ->add('extraParameters', null, ['label' => 'hgabka_logger.admin.field.extra', 'template' => '@HgabkaLogger/Admin/show_text.html.twig'])
            ->add('requestUri', null, ['label' => 'hgabka_logger.admin.field.url'])
            ->add('method', null, ['label' => 'hgabka_logger.admin.field.method'])
            ->add('controller', null, ['label' => 'hgabka_logger.admin.field.controller'])
            ->add('clientIp', null, ['label' => 'hgabka_logger.admin.field.ip'])
            ->add('userAgent', null, ['label' => 'hgabka_logger.admin.field.agent'])
            ->end()
        ;
    }
}
