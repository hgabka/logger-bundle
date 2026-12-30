<?php

namespace Hgabka\LoggerBundle\Admin;

use Hgabka\LoggerBundle\Entity\LogLogin;
use LogicException;
use Override;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\BooleanFilter;
use Sonata\DoctrineORMAdminBundle\Filter\ChoiceFilter;
use Sonata\DoctrineORMAdminBundle\Filter\StringFilter;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

use function count;

/**
 * Who logged in and out, and whose login failed.
 *
 * @extends AbstractLogAdmin<LogLogin>
 */
class LogLoginAdmin extends AbstractLogAdmin
{
    /** @var list<string> the firewalls whose logins are logged */
    private array $firewalls = [];

    /**
     * @param list<string> $firewalls
     */
    public function setFirewalls(array $firewalls): void
    {
        $this->firewalls = $firewalls;
    }

    #[Override]
    public function toString(object $object): string
    {
        return (string) $object->getUsername();
    }

    #[Override]
    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'log/logins';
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
            ->add('event', 'choice', ['label' => 'hgabka_logger.admin.field.event', 'sortable' => false, 'choices' => $this->getEventLabels(), 'choice_translation_domain' => 'logger'])
            ->add('success', 'boolean', ['label' => 'hgabka_logger.admin.field.success', 'sortable' => false])
        ;
        // with one firewall it would be the same in every row
        if (count($this->firewalls) > 1) {
            $list->add('firewall', null, ['label' => 'hgabka_logger.admin.field.firewall', 'sortable' => false]);
        }
        $list
            ->add('clientIp', null, ['label' => 'hgabka_logger.admin.field.ip', 'sortable' => false])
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
        $this->addUserAndTimeFilters($filter);

        $filter
            ->add('event', ChoiceFilter::class, [
                'label' => 'hgabka_logger.admin.field.event',
                'field_type' => ChoiceType::class,
                'field_options' => ['choices' => array_flip($this->getEventLabels()), 'choice_translation_domain' => 'logger'],
            ])
            ->add('success', BooleanFilter::class, ['label' => 'hgabka_logger.admin.field.success'])
            ->add('clientIp', StringFilter::class, ['label' => 'hgabka_logger.admin.field.ip'])
        ;

        if (count($this->firewalls) > 1) {
            $filter->add('firewall', ChoiceFilter::class, [
                'label' => 'hgabka_logger.admin.field.firewall',
                'field_type' => ChoiceType::class,
                'field_options' => ['choices' => array_combine($this->firewalls, $this->firewalls), 'choice_translation_domain' => false],
            ]);
        }
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->with('default', ['label' => 'hgabka_logger.admin.login.label'])
            ->add('createdAt', null, ['label' => 'hgabka_logger.admin.field.time', 'template' => '@HgabkaLogger/Admin/show_datetime.html.twig'])
            ->add('username', null, ['label' => 'hgabka_logger.admin.field.user'])
            ->add('originalUsername', null, ['label' => 'hgabka_logger.admin.field.original_user'])
            ->add('event', 'choice', ['label' => 'hgabka_logger.admin.field.event', 'choices' => $this->getEventLabels(), 'choice_translation_domain' => 'logger'])
            ->add('success', 'boolean', ['label' => 'hgabka_logger.admin.field.success'])
            ->add('reason', null, ['label' => 'hgabka_logger.admin.field.reason'])
            ->add('firewall', null, ['label' => 'hgabka_logger.admin.field.firewall'])
            ->add('clientIp', null, ['label' => 'hgabka_logger.admin.field.ip'])
            ->add('userAgent', null, ['label' => 'hgabka_logger.admin.field.agent'])
            ->end()
        ;
    }

    /**
     * @return array<string, string> event => translation key
     */
    private function getEventLabels(): array
    {
        $labels = [];
        foreach (LogLogin::EVENTS as $event) {
            $labels[$event] = 'hgabka_logger.admin.event.' . $event;
        }

        return $labels;
    }
}
