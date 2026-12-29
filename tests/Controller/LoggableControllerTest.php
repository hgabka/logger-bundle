<?php

namespace Hgabka\LoggerBundle\Tests\Controller;

use Hgabka\LoggerBundle\Controller\LoggableController;
use Hgabka\LoggerBundle\Event\LogActionEvent;
use Hgabka\LoggerBundle\Traits\LoggableTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * @coversNothing
 */
class LoggableControllerTest extends TestCase
{
    public function testItIsAnAbstractControllerWithTheLoggingTrait(): void
    {
        $this->assertTrue(is_subclass_of(LoggableController::class, AbstractController::class));
        $this->assertContains(LoggableTrait::class, class_uses(LoggableController::class));
    }

    public function testASubclassLogsThroughTheDispatcher(): void
    {
        $dispatcher = new EventDispatcher();
        $events = [];
        $dispatcher->addListener(LogActionEvent::EVENT_START, static function (LogActionEvent $event) use (&$events): void {
            $events[] = $event;
        });

        $controller = new class extends LoggableController {
            public function start(string $type): void
            {
                $this->logStart($type, ['%id%' => 5]);
            }
        };
        $controller->setDispatcher($dispatcher);
        $controller->start('order.save');

        $this->assertCount(1, $events);
        $this->assertSame('order.save', $events[0]->getType());
        $this->assertSame(['%id%' => 5], $events[0]->getParameters());
    }
}
