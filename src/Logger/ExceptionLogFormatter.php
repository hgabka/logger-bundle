<?php

namespace Hgabka\LoggerBundle\Logger;

use Monolog\Formatter\LineFormatter;

class ExceptionLogFormatter extends LineFormatter
{
    public const string SIMPLE_FORMAT = "[%datetime%] %message%\n";

    public function stringify($value): string
    {
        return $this->convertToString($value);
    }
}
