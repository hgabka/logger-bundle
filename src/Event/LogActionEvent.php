<?php

namespace Hgabka\LoggerBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;
use Traversable;

class LogActionEvent extends Event
{
    public const string EVENT_START = 'hgabka_logger.log_start';
    public const string EVENT_DONE = 'hgabka_logger.log_done';
    public const string EVENT_UPDATE = 'hgabka_logger.log_update';
    public const string EVENT_LOG = 'hgabka_logger.log_log';
    public const string EVENT_FORM = 'hgabka_logger.log_form';

    protected ?string $type = null;

    protected ?array $parameters = null;

    /** @var array|Traversable */
    protected $extraParameters;

    protected ?string $priority = null;

    /** @var object */
    protected $object;

    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * @return LogActionEvent
     */
    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getParameters(): ?array
    {
        return $this->parameters;
    }

    /**
     * @return LogActionEvent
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

    /**
     * @return LogActionEvent
     */
    public function setPriority(?string $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    /**
     * @return array|Traversable
     */
    public function getExtraParameters()
    {
        return $this->extraParameters;
    }

    /**
     * @param array|Traversable $extraParameters
     *
     * @return LogActionEvent
     */
    public function setExtraParameters($extraParameters): static
    {
        $this->extraParameters = $extraParameters;

        return $this;
    }

    /**
     * @return object
     */
    public function getObject()
    {
        return $this->object;
    }

    /**
     * @param mixed $object
     *
     * @return LogActionEvent
     */
    public function setObject($object): static
    {
        $this->object = $object;

        return $this;
    }
}
