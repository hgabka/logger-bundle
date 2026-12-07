<?php

namespace Hgabka\LoggerBundle\Controller;

use Hgabka\LoggerBundle\Traits\LoggableTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class LoggableController extends AbstractController
{
    use LoggableTrait;
}
