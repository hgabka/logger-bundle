<?php

namespace Hgabka\LoggerBundle\Tests\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\LoggerBundle\Entity\LogLogin;
use Hgabka\LoggerBundle\EventListener\LoginLogSubscriber;
use Hgabka\LoggerBundle\Helper\RoleRestriction;
use Hgabka\LoggerBundle\Logger\LoginLogger;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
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

        /** @var LogLogin $row */
        $row = $this->persisted[0];
        $this->assertSame(LogLogin::EVENT_LOGIN_FAILURE, $row->getEvent());
        $this->assertSame('admin', $row->getFirewall());
        $this->assertSame('boss', $row->getUsername());
        $this->assertSame('ROLE_SUPER_ADMIN', $row->getRestrictedRole());
        $this->assertFalse($row->isSuccess());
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
        $doctrine = $this->createStub(ManagerRegistry::class);
        $doctrine->method('getManager')->willReturn($em);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $tokenStorage = new TokenStorage();
        $logger = new LoginLogger($doctrine, new RequestStack(), new RoleRestriction(new RoleHierarchy([]), $tokenStorage, ['ROLE_SUPER_ADMIN']));

        return new LoginLogSubscriber($logger, $translator, $tokenStorage, $this->createStub(FirewallMap::class), new NullLogger(), ['admin']);
    }
}
