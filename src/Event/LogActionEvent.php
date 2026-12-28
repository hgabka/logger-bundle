<?php

namespace Hgabka\LoggerBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

class LogActionEvent extends Event
{
    public const string EVENT_START = 'hgabka_logger.log_start';
    public const string EVENT_DONE = 'hgabka_logger.log_done';
    public const string EVENT_UPDATE = 'hgabka_logger.log_update';
    public const string EVENT_LOG = 'hgabka_logger.log_log';
    public const string EVENT_FORM = 'hgabka_logger.log_form';

    protected ?string $type = null;

    /** @var null|array<string, mixed> */
    protected ?array $parameters = null;

    /** @var null|array<string, mixed>|object|string */
    protected array|object|string|null $extraParameters = null;

    protected ?string $priority = null;

    protected ?object $object = null;

    protected ?bool $logRequestData = null;

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * @return null|array<string, mixed>
     */
    public function getParameters(): ?array
    {
        return $this->parameters;
    }

    /**
     * @param null|array<string, mixed> $parameters
     */
    public function setParameters(?array $parameters): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    public function getPriority(): ?string
    {
        return $this->priority;
    }

    public function setPriority(?string $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    /**
     * @return null|array<string, mixed>|object|string
     */
    public function getExtraParameters(): array|object|string|null
    {
        return $this->extraParameters;
    }

    /**
     * @param null|array<string, mixed>|object|string $extraParameters
     */
    public function setExtraParameters(array|object|string|null $extraParameters): static
    {
        $this->extraParameters = $extraParameters;

        return $this;
    }

    public function getObject(): ?object
    {
        return $this->object;
    }

    public function setObject(?object $object): static
    {
        $this->object = $object;

        return $this;
    }

    public function getLogRequestData(): ?bool
    {
        return $this->logRequestData;
    }

    /**
     * Whether the POST and the request attributes are saved with the row; null: as configured (action_logger.log_request_data).
     */
    public function setLogRequestData(?bool $logRequestData): static
    {
        $this->logRequestData = $logRequestData;

        return $this;
    }
}
