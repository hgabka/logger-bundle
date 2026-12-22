<?php

namespace Hgabka\LoggerBundle\Logger;

use InvalidArgumentException;
use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

class ExceptionLogger
{
    protected ?LoggerInterface $logger = null;

    /**
     * @throws InvalidArgumentException
     */
    public function __construct(Logger $logger, FormatterInterface $formatter, ?string $path)
    {
        $this->logger = $logger;
        if (!empty($path)) {
            $handler = new StreamHandler($path . '/' . date('Ymd') . '.log');
            $handler->setFormatter($formatter);
            $this->logger->setHandlers([$handler]);
        }
    }

    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    public function setLogger(?LoggerInterface $logger): static
    {
        $this->logger = $logger;

        return $this;
    }
}
