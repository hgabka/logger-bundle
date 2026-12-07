<?php

namespace Hgabka\LoggerBundle\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity]
#[ORM\Table(name: 'hg_logger_log_column')]
#[ORM\Index(name: 'user_column_idx', columns: ['user_id'])]
#[ORM\Index(name: 'original_user_column_idx', columns: ['original_user_id'])]
class LogColumn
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

    #[ORM\Column(type: Types::STRING, name: 'table_name', nullable: true)]
    protected ?string $table = null;

    #[ORM\Column(type: Types::STRING, name: 'entity_class', nullable: true)]
    protected ?string $class = null;

    #[ORM\Column(type: Types::STRING, name: 'column_name', nullable: true)]
    protected ?string $column = null;

    #[ORM\Column(type: Types::STRING, name: 'field_name', nullable: true)]
    protected ?string $field = null;

    #[ORM\Column(type: Types::STRING, name: 'foreign_id', nullable: true)]
    protected ?string $foreignId = null;

    #[ORM\Column(type: 'hg_utils_longblob', name: 'old_value', nullable: true)]
    protected ?string $oldValue = null;

    #[ORM\Column(type: 'hg_utils_longblob', name: 'new_value', nullable: true)]
    protected ?string $newValue = null;

    #[ORM\Column(type: Types::STRING, name: 'mod_type', nullable: true)]
    protected ?string $modType = null;

    #[ORM\Column(type: Types::TEXT, name: 'entity_data', nullable: true)]
    protected ?string $data = null;

    #[ORM\Column(type: Types::STRING, name: 'session_id', nullable: true)]
    protected ?string $sessionId = null;

    #[ORM\Column(type: Types::STRING, name: 'controller', nullable: true)]
    protected ?string $controller = null;

    #[ORM\Column(type: Types::TEXT, name: 'request_uri', nullable: true)]
    protected ?string $requestUri = null;

    #[ORM\Column(type: Types::STRING, name: 'client_ip', nullable: true)]
    protected ?string $clientIp = null;

    #[ORM\Column(type: Types::TEXT, name: 'user_agent', nullable: true)]
    protected ?string $userAgent = null;

    #[ORM\Column(type: Types::TEXT, name: 'post', nullable: true)]
    protected ?string $post = null;

    #[ORM\Column(type: Types::TEXT, name: 'request_attributes', nullable: true)]
    protected ?string $requestAttributes = null;

    #[ORM\Column(type: Types::STRING, name: 'method', nullable: true)]
    protected ?string $method = null;

    #[ORM\Column(type: Types::TEXT, name: 'note', nullable: true)]
    protected ?string $note = null;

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

    public function getColumn(): ?string
    {
        return $this->column;
    }

    public function setColumn(?string $column): self
    {
        $this->column = $column;

        return $this;
    }

    public function getField(): ?string
    {
        return $this->field;
    }

    public function setField(?string $field): self
    {
        $this->field = $field;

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

    public function getOldValue(): ?string
    {
        return $this->oldValue;
    }

    public function setOldValue(?string $oldValue): self
    {
        $this->oldValue = $oldValue;

        return $this;
    }

    public function getNewValue(): ?string
    {
        return $this->newValue;
    }

    public function setNewValue(?string $newValue): self
    {
        $this->newValue = $newValue;

        return $this;
    }

    public function getModType(): ?string
    {
        return $this->modType;
    }

    public function setModType(?string $modType): self
    {
        $this->modType = $modType;

        return $this;
    }

    public function getData(): ?string
    {
        return $this->data;
    }

    public function setData(?string $data): self
    {
        $this->data = $data;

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

    public function getController(): ?string
    {
        return $this->controller;
    }

    public function setController(?string $controller): self
    {
        $this->controller = $controller;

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

    public function getMethod(): ?string
    {
        return $this->method;
    }

    public function setMethod(?string $method): self
    {
        $this->method = $method;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): self
    {
        $this->note = $note;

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

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
