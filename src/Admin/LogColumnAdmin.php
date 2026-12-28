<?php

namespace Hgabka\LoggerBundle\Admin;

use Hgabka\LoggerBundle\Entity\LogColumn;
use LogicException;
use Override;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\ChoiceFilter;
use Sonata\DoctrineORMAdminBundle\Filter\StringFilter;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

/**
 * The changed fields of the loggable entities.
 *
 * @extends AbstractLogAdmin<LogColumn>
 */
class LogColumnAdmin extends AbstractLogAdmin
{
    #[Override]
    public function toString(object $object): string
    {
        return sprintf('%s #%s', self::shortClass($object->getClass()), $object->getForeignId() ?? '?');
    }

    /**
     * The other rows of the same save: the same record, user and second.
     *
     * @return list<LogColumn>
     */
    public function getRowsOfSameSave(LogColumn $row): array
    {
        $alias = 'o';
        $query = $this->getEntityManager()->createQueryBuilder()
            ->select($alias)
            ->from(LogColumn::class, $alias)
            ->andWhere($alias . '.class = :class')
            ->andWhere($alias . '.createdAt = :createdAt')
            ->setParameter('class', $row->getClass())
            ->setParameter('createdAt', $row->getCreatedAt(), 'datetime_immutable')
        ;
        foreach (['foreignId' => $row->getForeignId(), 'userId' => $row->getUserId()] as $field => $value) {
            if (null === $value) {
                $query->andWhere($alias . '.' . $field . ' IS NULL');
            } else {
                $query->andWhere($alias . '.' . $field . ' = :' . $field)->setParameter($field, $value);
            }
        }

        return $query->orderBy($alias . '.id', 'ASC')->setMaxResults(200)->getQuery()->getResult();
    }

    #[Override]
    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'log/changes';
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add('createdAt', null, ['label' => 'hgabka_logger.admin.field.time', 'template' => '@HgabkaLogger/Admin/list_datetime.html.twig', 'sortable' => true, 'sort_field_mapping' => ['fieldName' => 'id'], 'sort_parent_association_mappings' => []])
            ->add('username', null, ['label' => 'hgabka_logger.admin.field.user', 'sortable' => false])
            ->add('modType', null, ['label' => 'hgabka_logger.admin.field.type', 'sortable' => false, 'template' => '@HgabkaLogger/Admin/list_mod_type.html.twig'])
            ->add('class', null, ['label' => 'hgabka_logger.admin.field.entity', 'sortable' => false, 'template' => '@HgabkaLogger/Admin/list_record.html.twig'])
            ->add('field', null, ['label' => 'hgabka_logger.admin.field.field', 'sortable' => false])
            ->add('oldValue', null, ['label' => 'hgabka_logger.admin.field.old', 'sortable' => false, 'template' => '@HgabkaLogger/Admin/list_value.html.twig'])
            ->add('newValue', null, ['label' => 'hgabka_logger.admin.field.new', 'sortable' => false, 'template' => '@HgabkaLogger/Admin/list_value.html.twig'])
            ->add(ListMapper::NAME_ACTIONS, null, ['label' => 'hgabka_logger.admin.field.actions', 'actions' => ['show' => []]])
        ;
    }

    #[Override]
    protected function getTimeField(): string
    {
        return 'createdAt';
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $this->addCommonFilters($filter);

        $filter
            ->add('field', StringFilter::class, ['label' => 'hgabka_logger.admin.field.field'])
            ->add('modType', ChoiceFilter::class, [
                'label' => 'hgabka_logger.admin.field.type',
                'field_type' => ChoiceType::class,
                'field_options' => [
                    'choices' => [
                        'hgabka_logger.admin.mod.INSERT' => 'INSERT',
                        'hgabka_logger.admin.mod.UPDATE' => 'UPDATE',
                        'hgabka_logger.admin.mod.DELETE' => 'DELETE',
                    ],
                    'choice_translation_domain' => 'logger',
                ],
            ])
        ;
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureShowFields(ShowMapper $show): void
    {
        // the POST and the request attributes are not shown: they can have passwords in them
        $show
            ->with('default', ['label' => 'hgabka_logger.admin.column.label'])
            ->add('createdAt', null, ['label' => 'hgabka_logger.admin.field.time', 'template' => '@HgabkaLogger/Admin/show_datetime.html.twig'])
            ->add('username', null, ['label' => 'hgabka_logger.admin.field.user'])
            ->add('originalUsername', null, ['label' => 'hgabka_logger.admin.field.original_user'])
            ->add('class', null, ['label' => 'hgabka_logger.admin.field.entity', 'template' => '@HgabkaLogger/Admin/show_record.html.twig'])
            ->add('id', null, ['label' => 'hgabka_logger.admin.same_save', 'template' => '@HgabkaLogger/Admin/show_same_save.html.twig'])
            ->add('data', null, ['label' => 'hgabka_logger.admin.field.data', 'template' => '@HgabkaLogger/Admin/show_text.html.twig'])
            ->add('requestUri', null, ['label' => 'hgabka_logger.admin.field.url'])
            ->add('controller', null, ['label' => 'hgabka_logger.admin.field.controller'])
            ->add('clientIp', null, ['label' => 'hgabka_logger.admin.field.ip'])
            ->add('userAgent', null, ['label' => 'hgabka_logger.admin.field.agent'])
            ->add('note', null, ['label' => 'hgabka_logger.admin.field.note'])
            ->end()
        ;
    }
}
