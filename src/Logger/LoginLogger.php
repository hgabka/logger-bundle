<?php

namespace Hgabka\LoggerBundle\Logger;

use Doctrine\Common\Util\ClassUtils;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\LoggerBundle\Entity\LogLogin;
use Hgabka\LoggerBundle\Helper\RoleRestriction;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Writes the rows of the login log. The data of the request, which has the password, is never saved.
 */
readonly class LoginLogger
{
    public function __construct(
        private ManagerRegistry $doctrine,
        private RequestStack $requestStack,
        private RoleRestriction $roleRestriction,
    ) {
    }

    public function log(string $event, ?string $firewall, ?UserInterface $user, ?string $username, ?UserInterface $originalUser = null, ?string $reason = null): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $row = new LogLogin()
            ->setEvent($event)
            ->setFirewall($firewall)
            ->setUsername($this->clean($username))
            ->setUserId($this->getUserId($user))
            ->setUserClass($user ? ClassUtils::getClass($user) : null)
            ->setOriginalUsername($this->clean($originalUser?->getUserIdentifier()))
            ->setOriginalUserId($this->getUserId($originalUser))
            ->setOriginalUserClass($originalUser ? ClassUtils::getClass($originalUser) : null)
            ->setSuccess(LogLogin::EVENT_LOGIN_FAILURE !== $event)
            ->setReason($reason)
            ->setClientIp($request?->getClientIp())
            ->setUserAgent($this->scrub($request?->headers->get('User-Agent')))
            ->setRestrictedRole($this->roleRestriction->getRoleFor($user, $originalUser))
        ;

        $em = $this->doctrine->getManager();
        $em->persist($row);
        $em->flush();
    }

    /**
     * Null for a user without a numeric id.
     */
    private function getUserId(?UserInterface $user): ?int
    {
        $id = null !== $user && method_exists($user, 'getId') ? $user->getId() : null;

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * The name typed into the login form can be anything.
     */
    private function clean(?string $username): ?string
    {
        return null === $username ? null : mb_substr($this->scrub($username), 0, 150);
    }

    private function scrub(?string $value): ?string
    {
        return null === $value ? null : mb_scrub($value, 'UTF-8');
    }
}
