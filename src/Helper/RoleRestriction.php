<?php

namespace Hgabka\LoggerBundle\Helper;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;
use Symfony\Component\Security\Core\User\UserInterface;

use function in_array;

/**
 * Which rows of the action log are only for the users having a role.
 */
final readonly class RoleRestriction
{
    /**
     * @param list<string> $restrictedRoles the strongest first
     */
    public function __construct(
        private RoleHierarchyInterface $roleHierarchy,
        private TokenStorageInterface $tokenStorage,
        private array $restrictedRoles = [],
    ) {
    }

    /**
     * The role needed to see what these users did; null: anybody seeing the log.
     */
    public function getRoleFor(?UserInterface ...$users): ?string
    {
        $roles = [];
        foreach ($users as $user) {
            if (null !== $user) {
                $roles = [...$roles, ...$this->roleHierarchy->getReachableRoleNames($user->getRoles())];
            }
        }

        foreach ($this->restrictedRoles as $role) {
            if (in_array($role, $roles, true)) {
                return $role;
            }
        }

        return null;
    }

    /**
     * @return array<string> the roles of the current user, with the inherited ones
     */
    public function getViewerRoles(): array
    {
        $token = $this->tokenStorage->getToken();

        return null === $token ? [] : $this->roleHierarchy->getReachableRoleNames($token->getRoleNames());
    }
}
