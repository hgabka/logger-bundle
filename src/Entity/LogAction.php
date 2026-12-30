<?php

namespace Hgabka\LoggerBundle\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity]
#[ORM\Table(name: 'hg_logger_log_action')]
#[ORM\Index(name: 'user_action_idx', columns: ['user_id'])]
#[ORM\Index(name: 'foreign_id_action_idx', columns: ['foreign_id'])]
#[ORM\Index(name: 'table_name_action_idx', columns: ['table_name'])]
#[ORM\Index(name: 'log_type_action_idx', columns: ['log_type'])]
#[ORM\Index(name: 'original_user_action_idx', columns: ['original_user_id'])]
#[ORM\Index(name: 'record_action_idx', columns: ['entity_class', 'foreign_id'])]
#[ORM\Index(name: 'created_at_action_idx', columns: ['created_at'])]
class LogAction implements ObjectLogInterface
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected ?int $id = null;

    #[ORM\Column(name: 'ident', type: Types::STRING, nullable: true)]
    protected ?string $ident = null;

    #[ORM\Column(name: 'user_id', type: Types::INTEGER, nullable: true)]
    protected ?int $userId = null;

    #[ORM\Column(name: 'original_user_id', type: Types::INTEGER, nullable: true)]
    protected ?int $originalUserId = null;

    #[ORM\Column(name: 'user_class', type: Types::STRING, nullable: true)]
    protected ?string $userClass = null;

    #[ORM\Column(name: 'original_user_class', type: Types::STRING, nullable: true)]
    protected ?string $originalUserClass = null;

    #[ORM\Column(name: 'username', type: Types::STRING, nullable: true)]
    protected ?string $username = null;

    #[ORM\Column(name: 'original_username', type: Types::STRING, nullable: true)]
    protected ?string $originalUsername = null;

    #[ORM\Column(name: 'session_id', type: Types::STRING, nullable: true)]
    protected ?string $sessionId = null;

    #[ORM\Column(name: 'time', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    protected ?DateTimeImmutable $time = null;

    #[ORM\Column(name: 'end_time', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    protected ?DateTimeImmutable $endTime = null;

    #[ORM\Column(name: 'controller', type: Types::STRING, nullable: true)]
    protected ?string $controller = null;

    #[ORM\Column(name: 'description', type: Types::TEXT, nullable: true)]
    protected ?string $description = null;

    #[ORM\Column(name: 'request_uri', type: Types::TEXT, nullable: true)]
    protected ?string $requestUri;

    #[ORM\Column(name: 'success', type: Types::BOOLEAN, nullable: true)]
    protected ?bool $success = null;

    #[ORM\Column(name: 'client_ip', type: Types::STRING, nullable: true)]
    protected ?string $clientIp = null;

    #[ORM\Column(name: 'user_agent', type: Types::TEXT, nullable: true)]
    protected ?string $userAgent = null;

    #[ORM\Column(name: 'log_type', type: Types::STRING, nullable: true)]
    protected ?string $type = null;

    #[ORM\Column(name: 'method', type: Types::STRING, nullable: true)]
    protected ?string $method = null;

    #[ORM\Column(name: 'post', type: Types::TEXT, nullable: true)]
    protected ?string $post = null;

    #[ORM\Column(name: 'request_attributes', type: Types::TEXT, nullable: true)]
    protected ?string $requestAttributes = null;

    #[ORM\Column(name: 'table_name', type: Types::STRING, nullable: true)]
    protected ?string $table = null;

    #[ORM\Column(name: 'entity_class', type: Types::STRING, nullable: true)]
    protected ?string $class = null;

    #[ORM\Column(name: 'foreign_id', type: Types::STRING, nullable: true)]
    protected ?string $foreignId = null;

    #[ORM\Column(name: 'extra_parameters', type: Types::TEXT, nullable: true)]
    protected ?string $extraParameters = null;

    #[ORM\Column(name: 'priority', type: Types::STRING, length: 10, nullable: true)]
    protected ?string $priority = null;

    /** The role needed to see the row in the admin; null: anybody seeing the log */
    #[ORM\Column(name: 'restricted_role', type: Types::STRING, length: 100, nullable: true)]
    protected ?string $restrictedRole = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    #[Gedmo\Timestampable(on: 'create')]
    protected ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    #[Gedmo\Timestampable(on: 'update')]
    protected ?DateTimeImmutable $updatedAt = null;

    public function getRestrictedRole(): ?string
    {
        return $this->restrictedRole;
    }

    public function setRestrictedRole(?string $restrictedRole): self
    {
        $this->restrictedRole = $restrictedRole;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getIdent(): ?string
    {
        return $this->ident;
    }

    public function setIdent(?string $ident): self
    {
        $this->ident = $ident;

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

    public function getOriginalUserId(): ?int
    {
        return $this->originalUserId;
    }

    public function setOriginalUserId(?int $originalUserId): self
    {
        $this->originalUserId = $originalUserId;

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

    public function getOriginalUserClass(): ?string
    {
        return $this->originalUserClass;
    }

    public function setOriginalUserClass(?string $originalUserClass): self
    {
        $this->originalUserClass = $originalUserClass;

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

    public function getOriginalUsername(): ?string
    {
        return $this->originalUsername;
    }

    public function setOriginalUsername(?string $originalUsername): self
    {
        $this->originalUsername = $originalUsername;

        return $this;
    }

    public function getSessionId(): ?string
    {
        return $this->sessionId;
    }

    public function setSessionId(?string $sessionId): self
    {
        $this->sessionId = $sessionId;

        return $this;
    }

    public function getTime(): ?DateTimeImmutable
    {
        return $this->time;
    }

    public function setTime(?DateTimeImmutable $time): self
    {
        $this->time = $time;

        return $this;
    }

    public function getEndTime(): ?DateTimeImmutable
    {
        return $this->endTime;
    }

    public function setEndTime(?DateTimeImmutable $endTime): self
    {
        $this->endTime = $endTime;

        return $this;
    }

    public function getController(): ?string
    {
        return $this->controller;
    }

    public function setController(?string $controller): self
    {
        $this->controller = $controller;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getRequestUri(): ?string
    {
        return $this->requestUri;
    }

    public function setRequestUri(?string $requestUri): self
    {
        $this->requestUri = $requestUri;

        return $this;
    }

    public function isSuccess(): ?bool
    {
        return $this->success;
    }

    public function setSuccess(?bool $success): self
    {
        $this->success = $success;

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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getMethod(): ?string
    {
        return $this->method;
    }

    public function setMethod(?string $method): self
    {
        $this->method = $method;

        return $this;
    }

    public function getPost(): ?string
    {
        return $this->post;
    }

    public function setPost(?string $post): self
    {
        $this->post = $post;

        return $this;
    }

    public function getRequestAttributes(): ?string
    {
        return $this->requestAttributes;
    }

    public function setRequestAttributes(?string $requestAttributes): self
    {
        $this->requestAttributes = $requestAttributes;

        return $this;
    }

    public function getTable(): ?string
    {
        return $this->table;
    }

    public function setTable(?string $table): self
    {
        $this->table = $table;

        return $this;
    }

    public function getClass(): ?string
    {
        return $this->class;
    }

    public function setClass(?string $class): self
    {
        $this->class = $class;

        return $this;
    }

    public function getForeignId(): ?string
    {
        return $this->foreignId;
    }

    public function setForeignId(?string $foreignId): self
    {
        $this->foreignId = $foreignId;

        return $this;
    }

    public function getExtraParameters(): ?string
    {
        return $this->extraParameters;
    }

    public function setExtraParameters(?string $extraParameters): self
    {
        $this->extraParameters = $extraParameters;

        return $this;
    }

    public function getPriority(): ?string
    {
        return $this->priority;
    }

    public function setPriority(?string $priority): self
    {
        $this->priority = $priority;

        return $this;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
