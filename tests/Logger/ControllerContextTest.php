<?php

namespace Hgabka\LoggerBundle\Tests\Logger;

use Hgabka\LoggerBundle\Helper\ControllerName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @coversNothing
 */
class ControllerContextTest extends TestCase
{
    #[DataProvider('controllers')]
    public function testEveryFormOfControllerBecomesText(mixed $controller, ?string $expected): void
    {
        $this->assertSame($expected, ControllerName::from($controller));
    }

    public static function controllers(): array
    {
        return [
            'string' => ['App\\Controller::index', 'App\\Controller::index'],
            'class and method' => [['App\\Controller', 'index'], 'App\\Controller::index'],
            'object and method' => [[new stdClass(), 'index'], 'stdClass::index'],
            'invokable' => [new stdClass(), 'stdClass'],
            'none' => [null, null],
        ];
    }
}
