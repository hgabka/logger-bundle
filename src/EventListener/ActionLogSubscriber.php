<?php

namespace Hgabka\LoggerBundle\EventListener;

use Hgabka\LoggerBundle\Event\LogActionEvent;
use Hgabka\LoggerBundle\Logger\ActionLogger;
use LogicException;
use RuntimeException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

readonly class ActionLogSubscriber implements EventSubscriberInterface
{
    /**
     * ActionLogSubscriber constructor.
     */
    public function __construct(protected ActionLogger $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LogActionEvent::EVENT_START => 'onStart',
            LogActionEvent::EVENT_DONE => 'onDone',
            LogActionEvent::EVENT_UPDATE => 'onUpdate',
            LogActionEvent::EVENT_LOG => 'onLog',
        ];
    }

    /**
     * @throws BadRequestException
     * @throws LogicException
     * @throws RuntimeException
     */
    public function onStart(LogActionEvent $event): void
    {
        $this->logger->start($event->getType(), $event->getParameters(), $event->getObject(), $event->getExtraParameters(), $event->getLogRequestData());
    }

    /**
     * @throws LogicException
     * @throws BadRequestException
     * @throws RuntimeException
     */
    public function onUpdate(LogActionEvent $event): void
    {
        $this->logger->update($event->getParameters(), $event->getObject(), $event->getPriority(), $event->getExtraParameters());
    }

    /**
     * @throws LogicException
     * @throws BadRequestException
     * @throws RuntimeException
     */
    public function onDone(): void
    {
        $this->logger->done();
    }

    /**
     * @throws BadRequestException
     * @throws LogicException
     * @throws RuntimeException
     */
    public function onLog(LogActionEvent $event): void
    {
        $this->logger->log($event->getType(), $event->getParameters(), $event->getObject(), $event->getPriority(), $event->getExtraParameters(), $event->getLogRequestData());
    }
}
