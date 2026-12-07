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
class LogAction implements ObjectLogInterface
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    protected ?int $id = null;

    #[ORM\Column(type: Types::STRING, name: 'ident', nullable: true)]
    protected ?string $ident = null;

    #[ORM\Column(type: Types::INTEGER, name: 'user_id', nullable: true)]
    protected ?int $userId = null;

    #[ORM\Column(type: Types::INTEGER, name: 'original_user_id', nullable: true)]
    protected ?int $originalUserId = null;

    #[ORM\Column(type: Types::STRING, name: 'user_class', nullable: true)]
    protected ?string $userClass = null;

    #[ORM\Column(type: Types::STRING, name: 'original_user_class', nullable: true)]
    protected ?string $originalUserClass = null;

    #[ORM\Column(type: Types::STRING, name: 'username', nullable: true)]
    protected ?string $username = null;

    #[ORM\Column(type: Types::STRING, name: 'original_username', nullable: true)]
    protected ?string $originalUsername = null;

    #[ORM\Column(type: Types::STRING, name: 'session_id', nullable: true)]
    protected ?string $sessionId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'time', nullable: true)]
    protected ?DateTimeImmutable $time = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'end_time', nullable: true)]
    protected ?DateTimeImmutable $endTime = null;

    #[ORM\Column(type: Types::STRING, name: 'controller', nullable: true)]
    protected ?string $controller = null;

    #[ORM\Column(type: Types::TEXT, name: 'description', nullable: true)]
    protected ?string $description = null;

    #[ORM\Column(type: Types::TEXT, name: 'request_uri', nullable: true)]
    protected ?string $requestUri;

    #[ORM\Column(type: Types::BOOLEAN, name: 'success', nullable: true)]
    protected ?bool $success = null;

    #[ORM\Column(type: Types::STRING, name: 'client_ip', nullable: true)]
    protected ?string $clientIp = null;

    #[ORM\Column(type: Types::TEXT, name: 'user_agent', nullable: true)]
    protected ?string $userAgent = null;

    #[ORM\Column(type: Types::STRING, name: 'log_type', nullable: true)]
    protected ?string $type = null;

    #[ORM\Column(type: Types::STRING, name: 'method', nullable: true)]
    protected ?string $method = null;

    #[ORM\Column(type: Types::TEXT, name: 'post', nullable: true)]
    protected ?string $post = null;

    #[ORM\Column(type: Types::TEXT, name: 'request_attributes', nullable: true)]
    protected ?string $requestAttributes = null;

    #[ORM\Column(type: Types::STRING, name: 'table_name', nullable: true)]
    protected ?string $table = null;

    #[ORM\Column(type: Types::STRING, name: 'entity_class', nullable: true)]
    protected ?string $class = null;

    #[ORM\Column(type: Types::STRING, name: 'foreign_id', nullable: true)]
    protected ?string $foreignId = null;

    #[ORM\Column(type: Types::TEXT, name: 'extra_parameters', nullable: true)]
    protected ?string $extraParameters = null;

    #[ORM\Column(type: Types::STRING, name: 'priority', length: 10, nullable: true)]
    protected ?string $priority = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'created_at')]
    #[Gedmo\Timestampable(on: 'create')]
    protected ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'updated_at')]
    #[Gedmo\Timestampable(on: 'update')]
    protected ?DateTimeImmutable $updatedAt = null;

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
