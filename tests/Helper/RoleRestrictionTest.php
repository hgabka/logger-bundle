<?php

namespace Hgabka\LoggerBundle\Tests\Helper;

use Hgabka\LoggerBundle\Helper\RoleRestriction;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Role\RoleHierarchy;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * @coversNothing
 */
class RoleRestrictionTest extends TestCase
{
    public function testTheStrongestReachableRoleRestrictsTheRow(): void
    {
        $restriction = $this->restriction();

        $this->assertSame('ROLE_SUPER_ADMIN', $restriction->getRoleFor(new InMemoryUser('a', null, ['ROLE_SUPER_ADMIN'])));
        $this->assertSame('ROLE_BOSS', $restriction->getRoleFor(new InMemoryUser('b', null, ['ROLE_BOSS'])));
        $this->assertNull($restriction->getRoleFor(new InMemoryUser('c', null, ['ROLE_ADMIN']), null));
        // impersonation: the original user counts too
        $this->assertSame('ROLE_SUPER_ADMIN', $restriction->getRoleFor(new InMemoryUser('c', null, ['ROLE_ADMIN']), new InMemoryUser('a', null, ['ROLE_SUPER_ADMIN'])));
    }

    public function testViewerRolesIncludeTheInheritedOnes(): void
    {
        $storage = new TokenStorage();
        $restriction = $this->restriction($storage);
        $this->assertSame([], $restriction->getViewerRoles());

        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('a', null, ['ROLE_SUPER_ADMIN']), 'admin', ['ROLE_SUPER_ADMIN']));
        $this->assertContains('ROLE_BOSS', $restriction->getViewerRoles());
    }

    private function restriction(?TokenStorage $storage = null): RoleRestriction
    {
        return new RoleRestriction(new RoleHierarchy(['ROLE_SUPER_ADMIN' => ['ROLE_BOSS'], 'ROLE_BOSS' => ['ROLE_ADMIN']]), $storage ?? new TokenStorage(), ['ROLE_SUPER_ADMIN', 'ROLE_BOSS']);
    }
}
