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

    protected ?array $parameters = null;

    protected array|object|string|null $extraParameters = null;

    protected ?string $priority = null;

    protected ?object $object = null;

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getParameters(): ?array
    {
        return $this->parameters;
    }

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

    public function getExtraParameters(): array|object|string|null
    {
        return $this->extraParameters;
    }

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
}
