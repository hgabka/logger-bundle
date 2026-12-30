<?php

namespace Hgabka\LoggerBundle\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A login, a failed login, a logout or an impersonation.
 */
#[ORM\Entity]
#[ORM\Table(name: 'hg_logger_log_login')]
#[ORM\Index(name: 'user_login_idx', columns: ['user_id'])]
#[ORM\Index(name: 'created_at_login_idx', columns: ['created_at'])]
class LogLogin
{
    public const string EVENT_LOGIN = 'login';
    public const string EVENT_LOGIN_FAILURE = 'login_failure';
    public const string EVENT_LOGOUT = 'logout';
    public const string EVENT_SWITCH_USER = 'switch_user';
    public const string EVENT_EXIT_USER = 'exit_user';

    public const array EVENTS = [self::EVENT_LOGIN, self::EVENT_LOGIN_FAILURE, self::EVENT_LOGOUT, self::EVENT_SWITCH_USER, self::EVENT_EXIT_USER];

    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected ?int $id = null;

    #[ORM\Column(name: 'event', type: Types::STRING, length: 20)]
    protected string $event = self::EVENT_LOGIN;

    #[ORM\Column(name: 'firewall', type: Types::STRING, length: 100, nullable: true)]
    protected ?string $firewall = null;

    #[ORM\Column(name: 'username', type: Types::STRING, nullable: true)]
    protected ?string $username = null;

    #[ORM\Column(name: 'user_id', type: Types::INTEGER, nullable: true)]
    protected ?int $userId = null;

    #[ORM\Column(name: 'user_class', type: Types::STRING, nullable: true)]
    protected ?string $userClass = null;

    #[ORM\Column(name: 'original_username', type: Types::STRING, nullable: true)]
    protected ?string $originalUsername = null;

    #[ORM\Column(name: 'original_user_id', type: Types::INTEGER, nullable: true)]
    protected ?int $originalUserId = null;

    #[ORM\Column(name: 'original_user_class', type: Types::STRING, nullable: true)]
    protected ?string $originalUserClass = null;

    #[ORM\Column(name: 'success', type: Types::BOOLEAN)]
    protected bool $success = true;

    /** Why the login failed */
    #[ORM\Column(name: 'reason', type: Types::STRING, nullable: true)]
    protected ?string $reason = null;

    #[ORM\Column(name: 'client_ip', type: Types::STRING, nullable: true)]
    protected ?string $clientIp = null;

    #[ORM\Column(name: 'user_agent', type: Types::TEXT, nullable: true)]
    protected ?string $userAgent = null;

    /** The role needed to see the row in the admin; null: anybody seeing the log */
    #[ORM\Column(name: 'restricted_role', type: Types::STRING, length: 100, nullable: true)]
    protected ?string $restrictedRole = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    protected DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEvent(): string
    {
        return $this->event;
    }

    public function setEvent(string $event): self
    {
        $this->event = $event;

        return $this;
    }

    public function getFirewall(): ?string
    {
        return $this->firewall;
    }

    public function setFirewall(?string $firewall): self
    {
        $this->firewall = $firewall;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): self
    {
        $this->username = $username;

        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(?int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function getUserClass(): ?string
    {
        return $this->userClass;
    }

    public function setUserClass(?string $userClass): self
    {
        $this->userClass = $userClass;

        return $this;
    }

    public function getOriginalUsername(): ?string
    {
        return $this->originalUsername;
    }

    public function setOriginalUsername(?string $originalUsername): self
    {
        $this->originalUsername = $originalUsername;

        return $this;
    }

    public function getOriginalUserId(): ?int
    {
        return $this->originalUserId;
    }

    public function setOriginalUserId(?int $originalUserId): self
    {
        $this->originalUserId = $originalUserId;

        return $this;
    }

    public function getOriginalUserClass(): ?string
    {
        return $this->originalUserClass;
    }

    public function setOriginalUserClass(?string $originalUserClass): self
    {
        $this->originalUserClass = $originalUserClass;

        return $this;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function setSuccess(bool $success): self
    {
        $this->success = $success;

        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): self
    {
        $this->reason = $reason;

        return $this;
    }

    public function getClientIp(): ?string
    {
        return $this->clientIp;
    }

    public function setClientIp(?string $clientIp): self
    {
        $this->clientIp = $clientIp;

        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): self
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function getRestrictedRole(): ?string
    {
        return $this->restrictedRole;
    }

    public function setRestrictedRole(?string $restrictedRole): self
    {
        $this->restrictedRole = $restrictedRole;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
