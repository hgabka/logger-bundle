<?php

namespace Hgabka\LoggerBundle\Traits;

use Hgabka\LoggerBundle\Event\LogActionEvent;
use Monolog\Logger;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\Attribute\Required;

use function is_string;

use const JSON_UNESCAPED_UNICODE;

trait LoggableTrait
{
    protected ?EventDispatcherInterface $dispatcher = null;

    #[Required]
    public function setDispatcher(EventDispatcherInterface $dispatcher): void
    {
        $this->dispatcher = $dispatcher;
    }

    protected function logStart($type, array $params = [], $object = null, $priority = null, $extraParameters = null): void
    {
        $priority ??= Logger::getLevelName(Logger::INFO);

        $event = new LogActionEvent();
        $event
            ->setType($type)
            ->setParameters($params)
            ->setPriority($priority)
            ->setObject($object)
        ;
        if ($extraParameters) {
            $event->setExtraParameters($extraParameters);
        }

        $this->dispatcher->dispatch($event, LogActionEvent::EVENT_START);
    }

    protected function logDone(): void
    {
        $event = new LogActionEvent();

        $this->dispatcher->dispatch($event, LogActionEvent::EVENT_DONE);
    }

    protected function logUpdate($params = null, $object = null, $priority = null, $extraParameters = null): void
    {
        $event = new LogActionEvent();
        $event->setParameters($params);
        if ($priority) {
            $event->setPriority($priority);
        }
        if ($extraParameters) {
            $event->setExtraParameters($extraParameters);
        }
        if ($object) {
            $event->setObject($object);
        }

        $this->dispatcher->dispatch($event, LogActionEvent::EVENT_UPDATE);
    }

    protected function logFormErrors($type, $params, FormInterface $form, $object = null): void
    {
        $this->logStart($type, $params, $object, Logger::ERROR);
        $this->logError($object, $form);
    }

    protected function logError($object = null, $extraParameters = null): void
    {
        $event = new LogActionEvent();
        $event
            ->setParameters(null)
            ->setPriority(Logger::getLevelName(Logger::ERROR))
        ;
        if ($extraParameters) {
            if ($extraParameters instanceof FormInterface) {
                $extraParameters = ['errors' => (string) $extraParameters->getErrors(true, false)];
            } elseif (is_string($extraParameters)) {
                $extraParameters = ['errors' => $extraParameters];
            }

            if (!is_string($extraParameters)) {
                $extraParameters = json_encode($extraParameters, JSON_UNESCAPED_UNICODE);
            }
            $event->setExtraParameters($extraParameters);
        }

        if ($object) {
            $event->setObject($object);
        }

        $this->dispatcher->dispatch($event, LogActionEvent::EVENT_UPDATE);
    }

    protected function actionLog($type, array $params = [], $object = null, $priority = null, $extraParameters = null): void
    {
        $this->logStart($type, $params, $object, $priority, $extraParameters);
        $this->logDone();
    }
}
