<?php

namespace Hgabka\LoggerBundle\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\LoggerBundle\Entity\LogAction;
use Hgabka\LoggerBundle\Entity\LogColumn;
use Hgabka\LoggerBundle\Entity\LogLogin;
use Hgabka\LoggerBundle\Helper\LoggableEntityInterface;
use Hgabka\LoggerBundle\Helper\RoleRestriction;
use IntlDateFormatter;
use Override;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Datagrid\DatagridInterface;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQueryInterface as ORMProxyQueryInterface;
use Sonata\DoctrineORMAdminBundle\Filter\ChoiceFilter;
use Sonata\DoctrineORMAdminBundle\Filter\DateRangeFilter;
use Sonata\DoctrineORMAdminBundle\Filter\StringFilter;
use Sonata\Form\Type\DateRangePickerType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * A log is only read. The tables can be big: the rows are ordered by their id (the primary key is in the order of the
 * time), and the admin is registered with the simple pager, which does not count them.
 *
 * @template T of object
 *
 * @extends AbstractAdmin<T>
 */
abstract class AbstractLogAdmin extends AbstractAdmin
{
    private EntityManagerInterface $entityManager;

    private RoleRestriction $roleRestriction;

    #[Required]
    public function setRoleRestriction(RoleRestriction $roleRestriction): void
    {
        $this->roleRestriction = $roleRestriction;
    }

    #[Required]
    public function setEntityManager(EntityManagerInterface $entityManager): void
    {
        $this->entityManager = $entityManager;
    }

    public static function shortClass(?string $class): string
    {
        return null === $class ? '' : substr((string) strrchr('\\' . $class, '\\'), 1);
    }

    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->entityManager;
    }

    /**
     * Whether the rows can be restricted to a role (they have a restrictedRole).
     */
    protected function isRestrictable(): bool
    {
        return true;
    }

    /**
     * The field of the list showing the time of the row.
     */
    abstract protected function getTimeField(): string;

    #[Override]
    protected function configureQuery(ProxyQueryInterface $query): ProxyQueryInterface
    {
        $query = parent::configureQuery($query);
        if (!$this->isRestrictable()) {
            return $query;
        }
        assert($query instanceof ORMProxyQueryInterface);
        $alias = $query->getQueryBuilder()->getRootAliases()[0];
        $condition = $alias . '.restrictedRole IS NULL';
        $roles = $this->roleRestriction->getViewerRoles();
        if ([] !== $roles) {
            $condition .= ' OR ' . $alias . '.restrictedRole IN (:viewerRoles)';
            $query->getQueryBuilder()->setParameter('viewerRoles', $roles);
        }
        $query->getQueryBuilder()->andWhere($condition);

        return $query;
    }

    /**
     * The page of a row does not go through the query of the list.
     *
     * @throws AccessDeniedException
     */
    #[Override]
    protected function alterObject(object $object): void
    {
        $role = $object instanceof LogAction || $object instanceof LogColumn || $object instanceof LogLogin ? $object->getRestrictedRole() : null;
        if (null !== $role && !in_array($role, $this->roleRestriction->getViewerRoles(), true)) {
            throw new AccessDeniedException();
        }
    }

    #[Override]
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(['list', 'show']);
    }

    #[Override]
    protected function configureBatchActions(array $actions): array
    {
        return [];
    }

    #[Override]
    protected function configureExportFields(): array
    {
        return [];
    }

    #[Override]
    protected function configureDefaultSortValues(array &$sortValues): void
    {
        // the newest first, shown on the column of the time (which is ordered by the id)
        $sortValues[DatagridInterface::SORT_BY] = $this->getTimeField();
        $sortValues[DatagridInterface::SORT_ORDER] = 'DESC';
    }

    /**
     * @param DatagridMapper<T> $filter
     */
    protected function addUserAndTimeFilters(DatagridMapper $filter): void
    {
        $filter
            ->add('username', StringFilter::class, ['label' => 'hgabka_logger.admin.field.user'])
            ->add('createdAt', DateRangeFilter::class, [
                'label' => 'hgabka_logger.admin.field.time',
                'field_type' => DateRangePickerType::class,
                'field_options' => [
                    // the long form of the language: 2026. december 1.
                    'field_options_start' => ['format' => IntlDateFormatter::LONG],
                    'field_options_end' => ['format' => IntlDateFormatter::LONG],
                ],
                'input_type' => 'datetime_immutable',
            ])
        ;
    }

    /**
     * @param DatagridMapper<T> $filter
     */
    protected function addCommonFilters(DatagridMapper $filter): void
    {
        $this->addUserAndTimeFilters($filter);

        $filter
            ->add('class', ChoiceFilter::class, [
                'label' => 'hgabka_logger.admin.field.entity',
                'field_type' => ChoiceType::class,
                'field_options' => ['choices' => $this->getEntityChoices(), 'choice_translation_domain' => false],
            ])
            // exact match, which can use the index
            ->add('foreignId', StringFilter::class, ['label' => 'hgabka_logger.admin.field.record', 'format' => '%s'])
        ;
    }

    /**
     * Whether only the loggable entities are offered in the filter of the entity.
     */
    protected function isOnlyLoggableOffered(): bool
    {
        return true;
    }

    /**
     * The entities of the application, from the mapping: asking the log table for them would read all of it.
     *
     * @return array<string, class-string>
     */
    private function getEntityChoices(): array
    {
        $choices = [];
        foreach ($this->entityManager->getMetadataFactory()->getAllMetadata() as $metadata) {
            $class = $metadata->getName();
            if ($metadata->isMappedSuperclass || str_starts_with($class, 'Hgabka\\LoggerBundle\\Entity\\') || ($this->isOnlyLoggableOffered() && !is_a($class, LoggableEntityInterface::class, true))) {
                continue;
            }
            $short = self::shortClass($class);
            $choices[isset($choices[$short]) ? $class : $short] = $class;
        }
        ksort($choices);

        return $choices;
    }
}
