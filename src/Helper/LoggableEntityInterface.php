<?php

namespace Hgabka\LoggerBundle\Helper;

interface LoggableEntityInterface
{
    /**
     * @return null|list<string>
     */
    public function getLogFields(): ?array;

    /**
     * @return null|list<string>
     */
    public function getNotLogFields(): ?array;
}
