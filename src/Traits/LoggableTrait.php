<?php

namespace Hgabka\LoggerBundle\Traits;

use Hgabka\LoggerBundle\Event\LogActionEvent;
use Monolog\Level;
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

    /**
     * @param array<string, mixed>                         $params
     * @param null|null|array<string, mixed>|object|string $extraParameters
     */
    protected function logStart(?string $type, array $params = [], ?object $object = null, ?string $priority = null, array|object|string|null $extraParameters = null): void
    {
        $priority ??= Level::Info->getName();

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

    /**
     * @param null|array<string, mixed>                    $params
     * @param null|null|array<string, mixed>|object|string $extraParameters
     */
    protected function logUpdate(?array $params = null, ?object $object = null, ?string $priority = null, array|object|string|null $extraParameters = null): void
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

    /**
     * @param array<string, mixed> $params
     */
    protected function logFormErrors(?string $type, array $params, FormInterface $form, ?object $object = null): void
    {
        $this->logStart($type, $params, $object, Level::Error->getName());
        $this->logError($object, $form);
    }

    /**
     * @param null|null|array<string, mixed>|object|string $extraParameters
     */
    protected function logError(?object $object = null, array|object|string|null $extraParameters = null): void
    {
        $event = new LogActionEvent();
        $event
            ->setParameters(null)
            ->setPriority(Level::Error->getName())
        ;
        if ($extraParameters) {
            if ($extraParameters instanceof FormInterface) {
                $extraParameters = ['errors' => (string) $extraParameters->getErrors(true, false)];
            } elseif (is_string($extraParameters)) {
                $extraParameters = ['errors' => $extraParameters];
            }

            $event->setExtraParameters(json_encode($extraParameters, JSON_UNESCAPED_UNICODE) ?: null);
        }

        if ($object) {
            $event->setObject($object);
        }

        $this->dispatcher->dispatch($event, LogActionEvent::EVENT_UPDATE);
    }

    /**
     * @param array<string, mixed>                         $params
     * @param null|null|array<string, mixed>|object|string $extraParameters
     */
    protected function actionLog(?string $type, array $params = [], ?object $object = null, ?string $priority = null, array|object|string|null $extraParameters = null): void
    {
        $this->logStart($type, $params, $object, $priority, $extraParameters);
        $this->logDone();
    }
}
