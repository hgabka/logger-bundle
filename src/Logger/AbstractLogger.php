<?php

namespace Hgabka\LoggerBundle\Logger;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\Common\Util\ClassUtils;
use Gedmo\Tool\Wrapper\AbstractWrapper;
use Hgabka\LoggerBundle\Entity\ObjectLogInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Throwable;

use function is_array;
use function is_object;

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
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Kontextus információk, minden ami globálisan elérhető.
     */
    protected function getContextOptions(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $user = $this->tokenStorage->getToken() ? $this->tokenStorage->getToken()->getUser() : null;
        $originalUser = null;
        $token = $this->tokenStorage->getToken();
        if ($token instanceof SwitchUserToken) {
            $originalUser = $token->getOriginalToken()->getUser();
        }
        $sessionObj = $this->getSession();

        if ($sessionObj) {
            $sessionObj->start();
            $session = $sessionObj->getId();
        } else {
            $session = null;
        }

        $accessor = PropertyAccess::createPropertyAccessor();

        return [
            static::OPT_USER => $user && is_object($user) ? $user->getId() : null,
            static::OPT_USER_OBJECT => $user && is_object($user) ? $user : null,
            static::OPT_ORIGINAL_USER => $originalUser && is_object($originalUser) ? $originalUser->getId() : null,
            static::OPT_ORIGINAL_USER_OBJECT => $originalUser && is_object($originalUser) ? $originalUser : null,
            static::OPT_USER_CLASS => $user && is_object($user) ? $this->getRealClass($user) : null,
            static::OPT_ORIGINAL_USER_CLASS => $originalUser && is_object($originalUser) ? $this->getRealClass($originalUser) : null,
            static::OPT_USER_AGENT => $request ? $request->headers->get('User-Agent') : null,
            static::OPT_IP => $request ? $request->getClientIp() : null,
            static::OPT_URL => $request ? $request->getRequestUri() : null,
            static::OPT_SESSION => $session ? $session : null,
            static::OPT_ACTION => $request ? $request->attributes->get('_controller') : null,
            static::OPT_USERNAME => $user && is_object($user) ? $user->getUserIdentifier() : null,
            static::OPT_ORIGINAL_USERNAME => $originalUser && is_object($originalUser) ? $originalUser->getUserIdentifier() : null,
        ];
    }

    /**
     * A user osztálya (Doctrine proxy esetén a valódi), hogy a user_id-hoz tartozó tábla azonosítható legyen.
     */
    protected function getRealClass(object $object): string
    {
        return ClassUtils::getClass($object);
    }

    protected function getEntityData($object): array
    {
        $em = $this->doctrine->getManager();
        if (is_object($object)) {
            $metaData = $em->getClassMetadata($object::class);
            $objClass = $metaData->getName();

            $fk = null;
            $table = null;

            if ($metaData) {
                $table = $metaData->getTableName();
                $wrapped = AbstractWrapper::wrap($object, $em);
                $fk = $wrapped->getIdentifier(false);

                if (is_array($fk)) {
                    $fk = implode('#', $fk);
                }

                if (empty($fk)) {
                    $fk = null;
                }
            }
        } else {
            $objClass = null;
            $table = null;
            $fk = null;
        }

        return ['class' => $objClass, 'table' => $table, 'key' => $fk];
    }

    protected function setObject(ObjectLogInterface $log, $object): array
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
}
