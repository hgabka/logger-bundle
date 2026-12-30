<?php

namespace Hgabka\LoggerBundle\Tests\EventListener;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\ORM\EntityManagerInterface;
use Hgabka\LoggerBundle\Entity\LogAction;
use Hgabka\LoggerBundle\EventListener\LoginLogSubscriber;
use Hgabka\LoggerBundle\Helper\RoleRestriction;
use Hgabka\LoggerBundle\Logger\ActionLogger;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Role\RoleHierarchy;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @coversNothing
 */
class LoginLogSubscriberTest extends TestCase
{
    /** @var list<object> */
    private array $persisted = [];

    public function testAFailedLoginOfASuperAdminIsRestrictedAndHasNoRequestData(): void
    {
        $this->subscriber()->onLoginFailure($this->failure('admin', new InMemoryUser('boss', null, ['ROLE_SUPER_ADMIN'])));

        /** @var LogAction $row */
        $row = $this->persisted[0];
        $this->assertSame(LoginLogSubscriber::TYPE_LOGIN_FAILURE, $row->getType());
        $this->assertSame('boss', $row->getUsername());
        $this->assertSame('ROLE_SUPER_ADMIN', $row->getRestrictedRole());
        $this->assertFalse($row->isSuccess());
        $this->assertNull($row->getPost());
    }

    public function testAnotherFirewallIsNotLogged(): void
    {
        $this->subscriber()->onLoginFailure($this->failure('buyers', new InMemoryUser('x', null)));

        $this->assertSame([], $this->persisted);
    }

    private function failure(string $firewall, InMemoryUser $user): LoginFailureEvent
    {
        $request = Request::create('/admin/login', 'POST', ['_password' => 'secret']);

        return new LoginFailureEvent(new BadCredentialsException(), $this->createStub(AuthenticatorInterface::class), $request, null, $firewall, new SelfValidatingPassport(new UserBadge($user->getUserIdentifier(), static fn () => $user)));
    }

    private function subscriber(): LoginLogSubscriber
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('persist')->willReturnCallback(function (object $object): void {
            $this->persisted[] = $object;
        });
        $doctrine = $this->createStub(Registry::class);
        $doctrine->method('getManager')->willReturn($em);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $tokenStorage = new TokenStorage();

        $logger = new ActionLogger($doctrine, $tokenStorage, $translator, new RequestStack(), $this->createStub(AuthorizationCheckerInterface::class), false, 'ident', 'logger', 'always');
        $logger->setRoleRestriction(new RoleRestriction(new RoleHierarchy([]), $tokenStorage, ['ROLE_SUPER_ADMIN']));

        return new LoginLogSubscriber($logger, $translator, $tokenStorage, $this->createStub(FirewallMap::class), new NullLogger(), ['admin']);
    }
}
