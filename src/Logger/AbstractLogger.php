<?php

namespace Hgabka\LoggerBundle\Logger;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Gedmo\Exception\UnsupportedObjectManagerException;
use Gedmo\Tool\Wrapper\AbstractWrapper;
use Hgabka\LoggerBundle\Entity\ObjectLogInterface;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Throwable;

use function is_array;

class AbstractLogger
{
    public const string OPT_USER = 'user';
    public const string OPT_USER_OBJECT = 'user_object';
    public const string OPT_ORIGINAL_USER = 'original_user';
    public const string OPT_ORIGINAL_USER_OBJECT = 'original_user_object';
    public const string OPT_USER_CLASS = 'user_class';
    public const string OPT_ORIGINAL_USER_CLASS = 'original_user_class';
    public const string OPT_URL = 'url';
    public const string OPT_IP = 'ip';
    public const string OPT_SESSION = 'session';
    public const string OPT_USER_AGENT = 'user_agent';
    public const string OPT_ACTION = 'action';
    public const string OPT_USERNAME = 'username';
    public const string OPT_ORIGINAL_USERNAME = 'original_username';

    protected Registry $doctrine;

    protected TokenStorageInterface $tokenStorage;

    protected string $ident;

    protected RequestStack $requestStack;

    protected AuthorizationCheckerInterface $authChecker;

    protected string $enabled;

    protected bool $debug;

    protected function getSession(): ?SessionInterface
    {
        try {
            return $this->requestStack->getSession();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Kontextus információk, minden ami globálisan elérhető.
     *
     * @throws RuntimeException
     *
     * @return array<string, mixed>
     */
    protected function getContextOptions(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();
        $originalUser = $token instanceof SwitchUserToken ? $token->getOriginalToken()->getUser() : null;

        $sessionObj = $this->getSession();
        $sessionObj?->start();
        $session = $sessionObj?->getId();

        return [
            static::OPT_USER => $this->getUserId($user),
            static::OPT_USER_OBJECT => $user,
            static::OPT_ORIGINAL_USER => $this->getUserId($originalUser),
            static::OPT_ORIGINAL_USER_OBJECT => $originalUser,
            static::OPT_USER_CLASS => $user ? $this->getRealClass($user) : null,
            static::OPT_ORIGINAL_USER_CLASS => $originalUser ? $this->getRealClass($originalUser) : null,
            static::OPT_USER_AGENT => $request?->headers->get('User-Agent'),
            static::OPT_IP => $request?->getClientIp(),
            static::OPT_URL => $request?->getRequestUri(),
            static::OPT_SESSION => $session ?: null,
            static::OPT_ACTION => $request?->attributes->get('_controller'),
            static::OPT_USERNAME => $user?->getUserIdentifier(),
            static::OPT_ORIGINAL_USERNAME => $originalUser?->getUserIdentifier(),
        ];
    }

    /**
     * A user osztálya (Doctrine proxy esetén a valódi), hogy a user_id-hoz tartozó tábla azonosítható legyen.
     *
     * @return class-string
     */
    protected function getRealClass(object $object): string
    {
        return ClassUtils::getClass($object);
    }

    /**
     * @throws UnsupportedObjectManagerException
     * @throws LogicException
     *
     * @return array{class: null|class-string, table: null|string, key: null|string}
     */
    protected function getEntityData(?object $object): array
    {
        $em = $this->getEntityManager();
        if (null !== $object) {
            $metaData = $em->getClassMetadata($object::class);
            $objClass = $metaData->getName();

            $table = $metaData->getTableName();
            $fk = AbstractWrapper::wrap($object, $em)->getIdentifier(false);

            if (is_array($fk)) {
                $fk = implode('#', $fk);
            }

            if (empty($fk)) {
                $fk = null;
            }
        } else {
            $objClass = null;
            $table = null;
            $fk = null;
        }

        return ['class' => $objClass, 'table' => $table, 'key' => $fk];
    }

    /**
     * @throws UnsupportedObjectManagerException
     * @throws LogicException
     *
     * @return array{class: null|class-string, table: null|string, key: null|string}
     */
    protected function setObject(ObjectLogInterface $log, ?object $object): array
    {
        $data = $this->getEntityData($object);
        ['class' => $objClass, 'table' => $table, 'key' => $fk] = $data;

        $log
            ->setTable($table)
            ->setClass($objClass)
            ->setForeignId($fk)
        ;

        return $data;
    }

    protected function isLoggingEnabled(): bool
    {
        $logEnv = $this->enabled;
        if ($this->debug) {
            return in_array($logEnv, ['always', 'debug'], true);
        }

        return in_array($logEnv, ['always', 'prod'], true);
    }

    /**
     * The id for the integer column of the log; null for a user with another kind of id.
     */
    protected function getNumericId(?UserInterface $user): ?int
    {
        $id = $this->getUserId($user);

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * The id of the user entity (the user interface itself has none: a user without an id method has no id in the log).
     */
    private function getUserId(?UserInterface $user): int|string|null
    {
        return null !== $user && method_exists($user, 'getId') ? $user->getId() : null;
    }

    /**
     * @throws InvalidArgumentException
     * @throws LogicException
     */
    private function getEntityManager(): EntityManagerInterface
    {
        $em = $this->doctrine->getManager();
        if (!$em instanceof EntityManagerInterface) {
            throw new LogicException('The logger needs the ORM entity manager');
        }

        return $em;
    }
}
