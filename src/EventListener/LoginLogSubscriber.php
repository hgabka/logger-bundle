<?php

namespace Hgabka\LoggerBundle\EventListener;

use Hgabka\LoggerBundle\Logger\ActionLogger;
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
 * Writes the logins, the failed logins, the logouts and the impersonations of the configured firewalls into the action log.
 */
readonly class LoginLogSubscriber implements EventSubscriberInterface
{
    public const string TYPE_LOGIN = 'security.login';
    public const string TYPE_LOGIN_FAILURE = 'security.login_failure';
    public const string TYPE_LOGOUT = 'security.logout';
    public const string TYPE_SWITCH_USER = 'security.switch_user';
    public const string TYPE_EXIT_USER = 'security.exit_user';

    /**
     * @param list<string> $firewalls
     */
    public function __construct(
        private ActionLogger $logger,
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
        $this->write(self::TYPE_LOGIN, $user, $user->getUserIdentifier());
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

        $this->write(self::TYPE_LOGIN_FAILURE, $user, $username, null, null, false, $event->getException()->getMessageKey());
    }

    public function onLogout(LogoutEvent $event): void
    {
        $token = $event->getToken();
        $user = $token?->getUser();
        if (null === $user || !$this->isLogged($event->getRequest())) {
            return;
        }

        $original = $token instanceof SwitchUserToken ? $token->getOriginalToken()->getUser() : null;
        $this->write(self::TYPE_LOGOUT, $user, $user->getUserIdentifier(), $original);
    }

    public function onSwitchUser(SwitchUserEvent $event): void
    {
        if (!$this->isLogged($event->getRequest())) {
            return;
        }

        // the event has the new token, the storage still the old one
        $token = $event->getToken();
        if ($token instanceof SwitchUserToken) {
            $type = self::TYPE_SWITCH_USER;
            $user = $event->getTargetUser();
            $original = $token->getOriginalToken()->getUser();
        } else {
            $type = self::TYPE_EXIT_USER;
            $user = $this->tokenStorage->getToken()?->getUser();
            $original = $event->getTargetUser();
        }

        $this->write($type, $user, $user?->getUserIdentifier(), $original);
    }

    private function isLogged(Request $request): bool
    {
        return in_array($this->firewallMap->getFirewallConfig($request)?->getName(), $this->firewalls, true);
    }

    private function write(string $type, ?UserInterface $user, ?string $username, ?UserInterface $original = null, ?string $extra = null, bool $success = true, ?string $reason = null): void
    {
        try {
            $description = $this->translator->trans('hgabka_logger.' . $type, ['%user%' => $this->clean($username) ?? '?'], 'logger');
            if (null !== $reason) {
                $extra = $this->translator->trans($reason, [], 'security');
            }

            $this->logger->logAuthentication($type, $description, $user, $this->clean($username), $original, $success, $extra);
        } catch (Throwable $e) {
            // the log must not prevent the login
            $this->errorLogger->error('The authentication could not be logged.', ['exception' => $e]);
        }
    }

    /**
     * The name typed into the login form can be anything.
     */
    private function clean(?string $username): ?string
    {
        return null === $username ? null : mb_substr(mb_scrub($username, 'UTF-8'), 0, 150);
    }
}
