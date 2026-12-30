<?php

namespace Hgabka\LoggerBundle\Admin;

use Hgabka\LoggerBundle\Entity\Notify;
use Hgabka\LoggerBundle\Entity\NotifyCall;
use Hgabka\LoggerBundle\Helper\SensitiveDataMasker;
use IntlDateFormatter;
use LogicException;
use Override;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\DateRangeFilter;
use Sonata\DoctrineORMAdminBundle\Filter\StringFilter;
use Sonata\Form\Type\DateRangePickerType;

use function in_array;
use function is_array;

use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * The exceptions of the application. Unlike the other logs, a row can be deleted: when the error comes back, it is a new
 * one again (and it is sent in an e-mail again).
 *
 * @extends AbstractLogAdmin<Notify>
 */
class LogExceptionAdmin extends AbstractLogAdmin
{
    private const int LISTED_CALLS = 50;

    #[Override]
    public function toString(object $object): string
    {
        return mb_strimwidth((string) $object->getMessage(), 0, 80, '…');
    }

    /**
     * The data of the request as saved, without the secrets: the rows written before 8.13.0 have them in plain text.
     */
    public function maskData(?string $json): ?string
    {
        if (null === $json || in_array($json, ['', '[]', '{}', 'null'], true)) {
            return null;
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            // a truncated JSON cannot be masked, so it is not shown
            return SensitiveDataMasker::MASK;
        }

        return (string) json_encode(SensitiveDataMasker::mask($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * The times of the last occurrences. The data of the server is not shown: it has the passwords of the application.
     *
     * @return list<NotifyCall>
     */
    public function getLastCalls(Notify $notify): array
    {
        return $this->getEntityManager()->getRepository(NotifyCall::class)
            ->findBy(['notify' => $notify], ['id' => 'DESC'], self::LISTED_CALLS);
    }

    #[Override]
    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'log/exceptions';
    }

    #[Override]
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(['list', 'show', 'delete', 'batch']);
    }

    /**
     * @param array<string, mixed> $actions
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function configureBatchActions(array $actions): array
    {
        return $actions;
    }

    /**
     * The errors are not of a user.
     */
    #[Override]
    protected function isRestrictable(): bool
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
            ->add('updatedAt', null, ['label' => 'hgabka_logger.admin.field.last_time', 'template' => '@HgabkaLogger/Admin/list_datetime.html.twig', 'sortable' => true])
            ->add('exceptionClass', null, ['label' => 'hgabka_logger.admin.field.exception', 'template' => '@HgabkaLogger/Admin/list_exception_class.html.twig'])
            ->add('message', null, ['label' => 'hgabka_logger.admin.field.message', 'template' => '@HgabkaLogger/Admin/list_value.html.twig'])
            ->add('callNumber', null, ['label' => 'hgabka_logger.admin.field.count'])
            ->add(ListMapper::NAME_ACTIONS, null, ['label' => 'hgabka_logger.admin.field.actions', 'actions' => ['show' => [], 'delete' => []]])
        ;
    }

    #[Override]
    protected function getTimeField(): string
    {
        return 'updatedAt';
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add('exceptionClass', StringFilter::class, ['label' => 'hgabka_logger.admin.field.exception'])
            ->add('message', StringFilter::class, ['label' => 'hgabka_logger.admin.field.message'])
            ->add('requestUri', StringFilter::class, ['label' => 'hgabka_logger.admin.field.url'])
            ->add('updatedAt', DateRangeFilter::class, [
                'label' => 'hgabka_logger.admin.field.last_time',
                'field_type' => DateRangePickerType::class,
                'field_options' => [
                    'field_options_start' => ['format' => IntlDateFormatter::LONG],
                    'field_options_end' => ['format' => IntlDateFormatter::LONG],
                ],
                'input_type' => 'datetime_immutable',
            ])
        ;
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureShowFields(ShowMapper $show): void
    {
        $data = ['template' => '@HgabkaLogger/Admin/show_data.html.twig'];
        $text = ['template' => '@HgabkaLogger/Admin/show_text.html.twig'];
        $time = ['template' => '@HgabkaLogger/Admin/show_datetime.html.twig'];

        $show
            ->with('default', ['label' => 'hgabka_logger.admin.exception.label'])
            ->add('exceptionClass', null, ['label' => 'hgabka_logger.admin.field.exception'])
            ->add('message', null, ['label' => 'hgabka_logger.admin.field.message'] + $text)
            ->add('code', null, ['label' => 'hgabka_logger.admin.field.code'])
            ->add('file', null, ['label' => 'hgabka_logger.admin.field.file'])
            ->add('line', null, ['label' => 'hgabka_logger.admin.field.line'])
            ->add('controller', null, ['label' => 'hgabka_logger.admin.field.controller'])
            ->add('serverName', null, ['label' => 'hgabka_logger.admin.field.host'])
            ->add('requestUri', null, ['label' => 'hgabka_logger.admin.field.url'])
            ->add('params', null, ['label' => 'hgabka_logger.admin.field.query'] + $data)
            ->add('post', null, ['label' => 'hgabka_logger.admin.field.post'] + $data)
            ->add('createdAt', null, ['label' => 'hgabka_logger.admin.field.first_time'] + $time)
            ->add('updatedAt', null, ['label' => 'hgabka_logger.admin.field.last_time'] + $time)
            ->add('callNumber', null, ['label' => 'hgabka_logger.admin.field.count'])
            ->add('id', null, ['label' => 'hgabka_logger.admin.field.calls', 'template' => '@HgabkaLogger/Admin/show_calls.html.twig'])
            ->add('traces', null, ['label' => 'hgabka_logger.admin.field.traces'] + $text)
            ->end()
        ;
    }
}
