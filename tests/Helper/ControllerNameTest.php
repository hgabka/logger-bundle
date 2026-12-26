<?php

namespace Hgabka\LoggerBundle\Tests\Helper;

use Hgabka\LoggerBundle\Helper\ExceptionNotifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

#[CoversClass(ExceptionNotifier::class)]
final class ControllerNameTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function controllers(): iterable
    {
        yield 'string' => ['App\Controller\A::index', 'App\Controller\A::index'];
        yield 'class and method' => [['App\Controller\A', 'index'], 'App\Controller\A::index'];
        yield 'object and method' => [[new stdClass(), 'index'], 'stdClass::index'];
        yield 'invokable' => [new stdClass(), 'stdClass'];
        yield 'none' => [null, ''];
    }

    #[DataProvider('controllers')]
    public function testEveryFormOfAControllerIsText(mixed $controller, string $expected): void
    {
        $stack = new RequestStack();
        $stack->push(new Request(attributes: ['_controller' => $controller]));

        $notifier = new ReflectionClass(ExceptionNotifier::class)->newInstanceWithoutConstructor();
        new ReflectionClass($notifier)->getProperty('requestStack')->setValue($notifier, $stack);

        self::assertSame($expected, new ReflectionMethod($notifier, 'getControllerName')->invoke($notifier));
    }
}
