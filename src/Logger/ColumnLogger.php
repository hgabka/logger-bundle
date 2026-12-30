<?php

namespace Hgabka\LoggerBundle\Logger;

use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\MappingException;
use Gedmo\Exception\UnsupportedObjectManagerException;
use Gedmo\Tool\Wrapper\AbstractWrapper;
use Hgabka\LoggerBundle\Entity\LogColumn;
use Hgabka\LoggerBundle\Helper\LoggableEntityInterface;
use Hgabka\LoggerBundle\Helper\RoleRestriction;
use Hgabka\LoggerBundle\Helper\SensitiveDataMasker;
use Hgabka\LoggerBundle\Helper\TextTruncator;
use InvalidArgumentException;
use ReflectionClass;
use RuntimeException;
use Stringable;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function is_object;

use const JSON_UNESCAPED_UNICODE;

class ColumnLogger extends AbstractLogger
{
    public const string MOD_TYPE_INSERT = 'INSERT';
    public const string MOD_TYPE_UPDATE = 'UPDATE';
    public const string MOD_TYPE_DELETE = 'DELETE';

    private ?RoleRestriction $roleRestriction = null;

    /**
     * ColumnLogger constructor.
     */
    public function __construct(
        protected Registry $doctrine,
        protected TokenStorageInterface $tokenStorage,
        protected TranslatorInterface $translator,
        protected RequestStack $requestStack,
        protected AuthorizationCheckerInterface $authChecker,
        protected bool $debug,
        protected string $ident,
        protected string $catalog,
        protected string $enabled,
        protected bool $logRequestData = true,
    ) {
    }

    public function setRoleRestriction(RoleRestriction $roleRestriction): void
    {
        $this->roleRestriction = $roleRestriction;
    }

    /**
     * Egy model mezőinek változásának logolása.
     *
     * @param string                    $action     LogColumnPeer::MOD_TYPE_* konstansok
     * @param null|array<string, mixed> $changeData mezőnév => [régi érték, új érték]
     *
     * @throws MappingException
     * @throws UnsupportedObjectManagerException
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     *
     * @return list<LogColumn>
     */
    public function logColumns(LoggableEntityInterface $obj, string $action, EntityManagerInterface $em, ?array $changeData = null): array
    {
        if (!$this->isLoggingEnabled()) {
            return [];
        }

        ini_set('memory_limit', '-1');

        $metaData = $em->getClassMetadata($obj::class);
        $objClass = $metaData->getName();

        $table = $metaData->getTableName();

        $isDelete = self::MOD_TYPE_DELETE === $action;
        $wrapped = AbstractWrapper::wrap($obj, $em);
        $fk = $wrapped->getIdentifier(false);

        if (is_array($fk)) {
            $fk = implode('#', $fk);
        }

        if (empty($fk)) {
            $fk = null;
        }

        // left out of the rows and of the saved data alike
        $hiddenFields = $obj->getNotLogFields() ?? [];
        $password = $obj instanceof PasswordAuthenticatedUserInterface ? (string) $obj->getPassword() : '';

        $entityData = [];
        foreach ($metaData->getColumnNames() as $column) {
            $field = $metaData->getFieldForColumn($column);
            $value = $metaData->getFieldValue($obj, $field);
            // the password hash, whatever its property is called
            if ('' !== $password && $value === $password) {
                $hiddenFields[] = $field;
            }
            if (!in_array($field, $hiddenFields, true)) {
                $entityData[$column] = $value;
            }
        }
        $context = $this->getContextOptions();
        $originalUser = $context[static::OPT_ORIGINAL_USER_OBJECT];

        $logs = [];
        if ($isDelete) {
            $log = new LogColumn();
            $log
                ->setTable($table)
                ->setClass($objClass)
                ->setForeignId($fk)
                ->setModType($action)
                ->setData(json_encode($entityData, JSON_UNESCAPED_UNICODE) ?: null)
            ;
            $this->setLogFields($log);
            if ($originalUser && is_object($originalUser)) {
                $log->setNote('Impersonated (original user: ' . $context[self::OPT_ORIGINAL_USERNAME] . ')');
            }
            $logs[] = $log;
        } else {
            $logFields = $obj->getLogFields();

            foreach ($changeData as $field => $change) {
                if (in_array($field, $hiddenFields, true)) {
                    continue;
                }

                if (!is_array($logFields) || (!empty($logFields) && !in_array($field, $logFields, true))) {
                    continue;
                }

                if (empty($logFields) && in_array($field, ['createdAt', 'updatedAt'], true)) {
                    continue;
                }

                $fieldName = $metaData->getColumnName($field);
                $oldVal = self::MOD_TYPE_INSERT === $action ? null : $change[0];
                $newVal = $change[1];

                try {
                    $mapping = $metaData->getFieldMapping($field);
                } catch (MappingException) {
                    $mapping = [];
                }
                $type = $mapping['type'] ?? null;

                if (($oldValue = $this->convertValue($oldVal, $type)) === ($newValue = $this->convertValue($newVal, $type))) {
                    continue;
                }

                $log = new LogColumn();
                $log
                    ->setTable($table)
                    ->setClass($objClass)
                    ->setForeignId($fk)
                    ->setColumn($fieldName)
                    ->setField($field)
                    ->setOldValue($oldValue)
                    ->setNewValue($newValue)
                    ->setModType($action)
                    ->setData(self::MOD_TYPE_INSERT === $action && empty($logs) ? (json_encode($entityData, JSON_UNESCAPED_UNICODE) ?: null) : null)
                ;
                $this->setLogFields($log);

                if ($originalUser) {
                    $log->setNote('Impersonated (original user: ' . $context[static::OPT_ORIGINAL_USERNAME] . ')');
                }
                $logs[] = $log;
            }
        }

        return $logs;
    }

    /**
     * @throws BadRequestException
     * @throws RuntimeException
     */
    protected function setLogFields(LogColumn $log): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $context = $this->getContextOptions();

        $log
            ->setIdent($this->ident)
            ->setRestrictedRole($this->roleRestriction?->getRoleFor($context[static::OPT_USER_OBJECT], $context[static::OPT_ORIGINAL_USER_OBJECT]))
            ->setPost($request && $this->logRequestData ? TextTruncator::truncate(json_encode(SensitiveDataMasker::mask($request->request->all()))) : null)
            ->setRequestAttributes($request && $this->logRequestData ? TextTruncator::truncate(json_encode(SensitiveDataMasker::mask($request->attributes->all()))) : null)
            ->setMethod($request ? ($request->getMethod() . ' (' . $request->getRealMethod() . ')') : null)
            ->setClientIp($context[static::OPT_IP])
            ->setController($context[static::OPT_ACTION])
            ->setSessionId($context[static::OPT_SESSION])
            ->setUserAgent($context[static::OPT_USER_AGENT])
            ->setUserId($context[static::OPT_USER])
            ->setUserClass($context[static::OPT_USER_CLASS])
            ->setOriginalUserClass($context[static::OPT_ORIGINAL_USER_CLASS])
            ->setOriginalUserId($context[static::OPT_ORIGINAL_USER])
            ->setUsername($context[static::OPT_USERNAME])
            ->setOriginalUsername($context[static::OPT_ORIGINAL_USERNAME])
            ->setRequestUri($context[static::OPT_URL])
        ;
    }

    /**
     * @throws InvalidArgumentException
     */
    protected function convertValue(mixed $value, ?string $type): string
    {
        if ($value instanceof DateTimeInterface) {
            $value = $value->format('date' === $type ? 'Y-m-d' : 'Y-m-d H:i:s');
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        } elseif (is_object($value) && method_exists($value, 'getId')) {
            // Entitás (akár Doctrine proxy): az azonosítója, a proxy belső állapotát nem érdemes serializálni
            $value = new ReflectionClass($this->getRealClass($value))->getShortName() . '#' . $value->getId();
        } elseif ($value instanceof Stringable) {
            $value = (string) $value;
        } elseif (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if ('boolean' === $type) {
            return $this->translator->trans('hgabka_logger.log_value.' . ($value ? 'yes' : 'no'), [], $this->catalog);
        }

        if ('integer' === $type) {
            return (string) (int) $value;
        }

        return (string) $value;
    }
}
