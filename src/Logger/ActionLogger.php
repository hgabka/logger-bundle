<?php

namespace Hgabka\LoggerBundle\Logger;

use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Registry;
use Hgabka\LoggerBundle\Entity\LogAction;
use Hgabka\LoggerBundle\Event\LogActionEvent;
use Hgabka\LoggerBundle\Helper\RoleRestriction;
use Hgabka\LoggerBundle\Helper\SensitiveDataMasker;
use Hgabka\LoggerBundle\Helper\TextTruncator;
use InvalidArgumentException;
use LogicException;
use Monolog\Level;
use RuntimeException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function is_array;
use function is_object;
use function is_string;

use const JSON_UNESCAPED_UNICODE;

class ActionLogger extends AbstractLogger
{
    /**
     * A start()-al elkezdett log.
     */
    protected ?LogAction $startedObj = null;

    private ?RoleRestriction $roleRestriction = null;

    /** @var array<string, mixed> the parts of the context which are not those of the current token */
    private array $contextOverride = [];

    /**
     * ColumnLogger constructor.
     */
    public function __construct(protected Registry $doctrine, protected TokenStorageInterface $tokenStorage, protected TranslatorInterface $translator, protected RequestStack $requestStack, protected AuthorizationCheckerInterface $authChecker, protected bool $debug, protected string $ident, protected string $catalog, protected string $enabled, protected bool $logRequestData = true)
    {
    }

    /**
     * Egy esemény kezdetének logolása.
     *
     * @param null|array<string, mixed>|string             $i18nParamsOrMessage String esetén ez lesz a szöveg
     * @param null|null|array<string, mixed>|object|string $extraParameters
     *
     * @throws BadRequestException
     * @throws LogicException
     * @throws RuntimeException
     */
    public function start(?string $type, array|string|null $i18nParamsOrMessage = null, ?object $object = null, array|object|string|null $extraParameters = null, ?bool $logRequestData = null): ?static
    {
        if (!$this->isLoggingEnabled()) {
            return null;
        }

        $this->startedObj = $this->logAction(LogActionEvent::EVENT_START, $type, $i18nParamsOrMessage, $object, null, $extraParameters, $logRequestData);

        return $this;
    }

    /**
     * Az elkezdett esemény log adatainak frissítése
     * Mindenképp meg kell hívni előtte a start()-ot.
     *
     * @param null|array<string, mixed>|string             $i18nParamsOrMessage String esetén ez lesz a szöveg
     * @param null|null|array<string, mixed>|object|string $extraParameters
     *
     * @throws LogicException
     * @throws BadRequestException
     * @throws RuntimeException
     */
    public function update(array|string|null $i18nParamsOrMessage = null, ?object $object = null, ?string $priority = null, array|object|string|null $extraParameters = null): ?static
    {
        if (!$this->isLoggingEnabled()) {
            return null;
        }

        if (null === $this->startedObj) {
            throw new LogicException('Az update() meghivasa elott meg kell hivni a start()-ot');
        }

        if (null === $i18nParamsOrMessage) {
            $i18nParamsOrMessage = $this->startedObj->getDescription();
        }
        if (null !== $priority) {
            $this->startedObj->setPriority($priority);
        }
        if (null !== $extraParameters) {
            $this->startedObj->setExtraParameters(is_string($extraParameters) ? $extraParameters : (json_encode($extraParameters, JSON_UNESCAPED_UNICODE) ?: null));
        }

        $this->logAction(LogActionEvent::EVENT_UPDATE, $this->startedObj->getType(), $i18nParamsOrMessage, $object, $priority, $extraParameters);

        return $this;
    }

    /**
     * Az elkezdett esemény logolásának befejezése
     * Mindenképp meg kell hívni előtte a start()-ot.
     *
     * @throws LogicException
     * @throws BadRequestException
     * @throws RuntimeException
     */
    public function done(): ?static
    {
        if (!$this->isLoggingEnabled()) {
            return null;
        }

        if (null === $this->startedObj) {
            throw new LogicException('A done() meghivasa elott meg kell hivni a start()-ot');
        }

        $this->logAction(LogActionEvent::EVENT_DONE, null);
        $this->startedObj = null;

        return $this;
    }

    /**
     * Egy esemény azonnali logolása.
     *
     * @param null|array<string, mixed>|string             $i18nParamsOrMessage String esetén ez lesz a szöveg
     * @param null|string                                  $priority            a Monolog szint neve (pl. INFO, ERROR)
     * @param null|null|array<string, mixed>|object|string $extraParameters
     *
     * @throws BadRequestException
     * @throws LogicException
     * @throws RuntimeException
     */
    public function log(?string $type, array|string|null $i18nParamsOrMessage = null, ?object $object = null, ?string $priority = null, array|object|string|null $extraParameters = null, ?bool $logRequestData = null): static
    {
        $this->logAction(LogActionEvent::EVENT_LOG, $type, $i18nParamsOrMessage, $object, $priority, $extraParameters, $logRequestData);

        return $this;
    }

    public function setRoleRestriction(RoleRestriction $roleRestriction): void
    {
        $this->roleRestriction = $roleRestriction;
    }

    /**
     * A login, logout or impersonation: the user is not (yet, or any more) the one of the token, and the data of the
     * request, which has the password, is never saved.
     *
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws RuntimeException
     */
    public function logAuthentication(string $type, string $description, ?UserInterface $user, ?string $username, ?UserInterface $originalUser = null, bool $success = true, ?string $extraParameters = null): void
    {
        $this->contextOverride = [
            static::OPT_USER => $this->getNumericId($user),
            static::OPT_USER_OBJECT => $user,
            static::OPT_USER_CLASS => $user ? $this->getRealClass($user) : null,
            static::OPT_USERNAME => $username,
            static::OPT_ORIGINAL_USER => $this->getNumericId($originalUser),
            static::OPT_ORIGINAL_USER_OBJECT => $originalUser,
            static::OPT_ORIGINAL_USER_CLASS => $originalUser ? $this->getRealClass($originalUser) : null,
            static::OPT_ORIGINAL_USERNAME => $originalUser?->getUserIdentifier(),
        ];

        try {
            $this->logAction(LogActionEvent::EVENT_LOG, $type, $description, null, $success ? null : Level::Error->getName(), $extraParameters, false);
        } finally {
            $this->contextOverride = [];
        }
    }

    protected function getContextOptions(): array
    {
        return array_replace(parent::getContextOptions(), $this->contextOverride);
    }

    /**
     * Logolás meghívás.
     *
     * @param null|array<string, mixed>|string             $i18nParamsOrMessage
     * @param null|string                                  $priority            a Monolog szint neve (pl. INFO, ERROR)
     * @param null|null|array<string, mixed>|object|string $extraParameters
     *
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws RuntimeException
     */
    protected function logAction(string $kind, ?string $type, array|string|null $i18nParamsOrMessage = [], ?object $object = null, ?string $priority = null, array|object|string|null $extraParameters = null, ?bool $logRequestData = null): ?LogAction
    {
        if (!$this->isLoggingEnabled()) {
            return null;
        }

        $em = $this->doctrine->getManager();
        if (null === $i18nParamsOrMessage && LogActionEvent::EVENT_UPDATE !== $kind) {
            $i18nParamsOrMessage = [];
        }
        $priority = $priority ?: Level::Info->getName();
        $context = $this->getContextOptions();

        if (is_array($extraParameters) || is_object($extraParameters)) {
            $extraParameters = json_encode($extraParameters, JSON_UNESCAPED_UNICODE) ?: null;
        }

        if ($context[static::OPT_ORIGINAL_USER]) {
            if (empty($extraParameters)) {
                $extraParameters = '';
            }
            $extraParameters .= ((empty($extraParameters) ? "\n" : '') . 'Impersonated (original user: ' . $context[static::OPT_ORIGINAL_USERNAME] . ')');
        }

        switch ($kind) {
            case LogActionEvent::EVENT_UPDATE:
            case LogActionEvent::EVENT_LOG:
            case LogActionEvent::EVENT_START:

                $request = $this->requestStack->getCurrentRequest();
                if (LogActionEvent::EVENT_UPDATE === $kind) {
                    $obj = $this->startedObj;
                } else {
                    $obj = new LogAction();
                    $dataRequest = ($logRequestData ?? $this->logRequestData) ? $request : null;
                    $obj
                        ->setIdent($this->ident)
                        ->setTime(new DateTimeImmutable())
                        ->setType($type)
                        ->setPriority($priority)
                        ->setPost($dataRequest ? TextTruncator::truncate(json_encode(SensitiveDataMasker::mask($dataRequest->request->all()))) : null)
                        ->setRequestAttributes($dataRequest ? TextTruncator::truncate(json_encode(SensitiveDataMasker::mask($dataRequest->attributes->all()))) : null)
                        ->setMethod($request ? ($request->getMethod() . ' (' . $request->getRealMethod() . ')') : null)
                        // a one-off row has no done() to tell it succeeded
                        ->setSuccess(LogActionEvent::EVENT_LOG === $kind && Level::Error->getName() !== $priority)
                        ->setExtraParameters($extraParameters)
                    ;
                }

                // an update never takes the restriction away
                $restrictedRole = $this->roleRestriction?->getRoleFor($context[static::OPT_USER_OBJECT], $context[static::OPT_ORIGINAL_USER_OBJECT]);
                if (null !== $restrictedRole) {
                    $obj->setRestrictedRole($restrictedRole);
                }

                $obj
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
                $extraParameters = empty($obj->getExtraParameters()) || $extraParameters === $obj->getExtraParameters()
                    ? $extraParameters
                    : $obj->getExtraParameters() . ("\n" . $extraParameters)
                ;

                $obj->setExtraParameters($extraParameters);

                if (null !== $object) {
                    $this->setObject($obj, $object);
                }

                if (is_string($i18nParamsOrMessage)) {
                    $obj->setDescription($i18nParamsOrMessage);
                } elseif (LogActionEvent::EVENT_UPDATE !== $kind || null !== $i18nParamsOrMessage) {
                    // type fordítása a paraméterek segítségével (az update nem írja felül a szöveget, ha nincs megadva paraméter)
                    $obj->setDescription($this->translator->trans($type, $i18nParamsOrMessage, $this->catalog));
                }

                break;
            case LogActionEvent::EVENT_DONE:
                if ($this->startedObj) {
                    $this->startedObj
                        ->setEndTime(new DateTimeImmutable())
                        ->setSuccess($this->startedObj->getPriority() !== Level::Error->getName())
                    ;
                    $em->persist($this->startedObj);
                    $em->flush();
                }
                $obj = null;

                break;
            default:
                throw new LogicException('Érvénytelen log fajta: ' . $kind);
        }

        if ($obj) {
            $em->persist($obj);
            $em->flush();
        }

        return $obj;
    }
}
