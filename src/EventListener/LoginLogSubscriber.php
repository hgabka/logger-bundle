<?php

namespace Hgabka\LoggerBundle\EventListener;

use Hgabka\LoggerBundle\Entity\LogLogin;
use Hgabka\LoggerBundle\Logger\LoginLogger;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;
use Symfony\Component\Security\Http\Event\SwitchUserEvent;
use Symfony\Component\Security\Http\SecurityEvents;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

use function in_array;

/**
 * Writes the logins, the failed logins, the logouts and the impersonations of the configured firewalls into the login log.
 */
readonly class LoginLogSubscriber implements EventSubscriberInterface
{
    /**
     * @param list<string> $firewalls
     */
    public function __construct(
        private LoginLogger $logger,
        private TranslatorInterface $translator,
        private TokenStorageInterface $tokenStorage,
        private FirewallMap $firewallMap,
        private LoggerInterface $errorLogger,
        private array $firewalls,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            LoginFailureEvent::class => 'onLoginFailure',
            LogoutEvent::class => 'onLogout',
            SecurityEvents::SWITCH_USER => 'onSwitchUser',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        if (!in_array($event->getFirewallName(), $this->firewalls, true)) {
            return;
        }

        $user = $event->getUser();
        $this->write(LogLogin::EVENT_LOGIN, $event->getFirewallName(), $user, $user->getUserIdentifier());
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        if (!in_array($event->getFirewallName(), $this->firewalls, true)) {
            return;
        }

        $passport = $event->getPassport();
        $badge = $passport?->getBadge(UserBadge::class);
        $username = $badge instanceof UserBadge ? $badge->getUserIdentifier() : null;
        $user = null;
        if ($passport instanceof Passport) {
            try {
                $user = $passport->getUser();
            } catch (Throwable) {
                // there is no such user
            }
        }

        $this->write(LogLogin::EVENT_LOGIN_FAILURE, $event->getFirewallName(), $user, $username, null, $event->getException()->getMessageKey());
    }

    public function onLogout(LogoutEvent $event): void
    {
        $token = $event->getToken();
        $user = $token?->getUser();
        $firewall = $this->getLoggedFirewall($event->getRequest());
        if (null === $user || null === $firewall) {
            return;
        }

        $original = $token instanceof SwitchUserToken ? $token->getOriginalToken()->getUser() : null;
        $this->write(LogLogin::EVENT_LOGOUT, $firewall, $user, $user->getUserIdentifier(), $original);
    }

    public function onSwitchUser(SwitchUserEvent $event): void
    {
        $firewall = $this->getLoggedFirewall($event->getRequest());
        if (null === $firewall) {
            return;
        }

        // the event has the new token, the storage still the old one
        $token = $event->getToken();
        if ($token instanceof SwitchUserToken) {
            $type = LogLogin::EVENT_SWITCH_USER;
            $user = $event->getTargetUser();
            $original = $token->getOriginalToken()->getUser();
        } else {
            $type = LogLogin::EVENT_EXIT_USER;
            $user = $this->tokenStorage->getToken()?->getUser();
            $original = $event->getTargetUser();
        }

        $this->write($type, $firewall, $user, $user?->getUserIdentifier(), $original);
    }

    /**
     * The firewall of the request, if its logins are logged.
     */
    private function getLoggedFirewall(Request $request): ?string
    {
        $name = $this->firewallMap->getFirewallConfig($request)?->getName();

        return in_array($name, $this->firewalls, true) ? $name : null;
    }

    private function write(string $type, string $firewall, ?UserInterface $user, ?string $username, ?UserInterface $original = null, ?string $reasonKey = null): void
    {
        try {
            $reason = null === $reasonKey ? null : $this->translator->trans($reasonKey, [], 'security');

            $this->logger->log($type, $firewall, $user, $username, $original, $reason);
        } catch (Throwable $e) {
            // the log must not prevent the login
            $this->errorLogger->error('The authentication could not be logged.', ['exception' => $e]);
        }
    }
}
