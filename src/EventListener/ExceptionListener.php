<?php

namespace Hgabka\LoggerBundle\EventListener;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\LoggerBundle\Helper\ExceptionNotifier;
use LogicException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

readonly class ExceptionListener
{
    public function __construct(protected ExceptionNotifier $notifier)
    {
    }

    /**
     * @throws ORMException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     * @throws SuspiciousOperationException
     * @throws UniqueConstraintViolationException
     * @throws BadRequestException
     * @throws LogicException
     */
    public function onKernelException(ExceptionEvent $event): void
    {
        // You get the exception object from the received event
        $exception = $event->getThrowable();

        $this->notifier->trigger($exception);
    }
}
