<?php

namespace Hgabka\LoggerBundle\Helper;

/**
 * The controller of a request as text: a route may give it as a string, as [class or object, method] or as an object.
 */
final class ControllerName
{
    public static function from(mixed $controller): ?string
    {
        if (is_array($controller) && isset($controller[0], $controller[1])) {
            [$target, $method] = $controller;

            return (is_object($target) ? $target::class : (string) $target) . '::' . $method;
        }

        if (is_object($controller)) {
            return $controller::class;
        }

        return is_string($controller) ? $controller : null;
    }
}
