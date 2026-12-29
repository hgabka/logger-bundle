<?php

namespace Hgabka\LoggerBundle\Tests\Logger;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\ORM\EntityManagerInterface;
use Hgabka\LoggerBundle\Entity\LogAction;
use Hgabka\LoggerBundle\Logger\ActionLogger;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @coversNothing
 */
class ActionLoggerTest extends TestCase
{
    /** @var list<object> */
    private array $persisted = [];

    private int $flushes = 0;

    #[DataProvider('enabledMatrix')]
    public function testLoggingEnabledDependsOnEnvironment(string $enabled, bool $debug, bool $expected): void
    {
        $this->logger($enabled, $debug)->log('type', 'message');

        $this->assertSame($expected, [] !== $this->persisted);
    }

    public static function enabledMatrix(): array
    {
        return [
            'always, prod' => ['always', false, true],
            'always, debug' => ['always', true, true],
            'prod, prod' => ['prod', false, true],
            'prod, debug' => ['prod', true, false],
            'debug, prod' => ['debug', false, false],
            'debug, debug' => ['debug', true, true],
            'never, prod' => ['never', false, false],
            'never, debug' => ['never', true, false],
        ];
    }

    public function testStartPersistsActionWithTranslatedDescription(): void
    {
        $request = Request::create('/orders', 'POST', ['a' => 1]);
        $request->attributes->set('_controller', 'App\\Controller\\OrderController::save');
        $logger = $this->logger('always', false, $request);

        $this->assertSame($logger, $logger->start('order.save', ['%id%' => 7]));

        /** @var LogAction $action */
        $action = $this->persisted[0];
        $this->assertInstanceOf(LogAction::class, $action);
        $this->assertSame('order.save', $action->getType());
        $this->assertSame('logger|order.save|{"%id%":7}', $action->getDescription());
        $this->assertSame('ident', $action->getIdent());
        $this->assertFalse($action->isSuccess());
        $this->assertSame('/orders', $action->getRequestUri());
        $this->assertSame('App\\Controller\\OrderController::save', $action->getController());
        $this->assertSame('POST (POST)', $action->getMethod());
        $this->assertSame('{"a":1}', $action->getPost());
    }

    public function testStartWithoutParametersTranslatesWithAnEmptyParameterList(): void
    {
        $this->logger()->start('order.save');

        $this->assertSame('logger|order.save|[]', $this->persisted[0]->getDescription());
    }

    public function testLogWithoutParametersDoesNotFail(): void
    {
        $this->logger()->log('order.save');

        $this->assertSame('logger|order.save|[]', $this->persisted[0]->getDescription());
    }

    public function testStringMessageIsUsedAsDescription(): void
    {
        $this->logger()->start('custom', 'Saját szöveg');

        $this->assertSame('Saját szöveg', $this->persisted[0]->getDescription());
    }

    public function testRequestDataCanBeLeftOutOfARow(): void
    {
        $logger = $this->logger(request: new Request(request: ['content' => 'long']));
        $logger->log('order.save', [], logRequestData: false);
        $logger->log('order.save', []);

        $this->assertNull($this->persisted[0]->getPost());
        $this->assertNull($this->persisted[0]->getRequestAttributes());
        $this->assertSame('{"content":"long"}', $this->persisted[1]->getPost());
    }

    public function testOneOffRowIsSuccessfulUnlessItIsAnError(): void
    {
        $logger = $this->logger();
        $logger->log('order.save', []);
        $logger->log('order.save', [], null, 'ERROR');

        $this->assertTrue($this->persisted[0]->isSuccess());
        $this->assertFalse($this->persisted[1]->isSuccess());
    }

    public function testDoneMarksActionSuccessful(): void
    {
        $logger = $this->logger();
        $logger->start('order.save', []);
        $logger->done();

        $action = $this->persisted[0];
        $this->assertTrue($action->isSuccess());
        $this->assertNotNull($action->getEndTime());
    }

    public function testDoneAfterErrorPriorityIsNotSuccessful(): void
    {
        $logger = $this->logger();
        $logger->start('order.save', []);
        $logger->update(null, null, 'ERROR');
        $logger->done();

        $this->assertFalse($this->persisted[0]->isSuccess());
    }

    public function testUpdateKeepsDescriptionWhenNoNewMessageIsGiven(): void
    {
        $logger = $this->logger();
        $logger->start('order.save', ['%id%' => 1]);
        $description = $this->persisted[0]->getDescription();

        $logger->update();

        $this->assertSame($description, $this->persisted[0]->getDescription());
    }

    public function testUpdateAndDoneRequireStart(): void
    {
        $logger = $this->logger();

        try {
            $logger->update();
            $this->fail('update() without start() must fail');
        } catch (LogicException $e) {
            $this->assertStringContainsString('start()', $e->getMessage());
        }

        $this->expectException(LogicException::class);
        $logger->done();
    }

    public function testDisabledLoggerSilentlyIgnoresLifecycleCalls(): void
    {
        $logger = $this->logger('never');

        $this->assertNull($logger->start('x', []));
        $this->assertNull($logger->update());
        $this->assertNull($logger->done());
        $this->assertSame([], $this->persisted);
    }

    public function testArrayExtraParametersAreStoredAsJson(): void
    {
        $this->logger()->log('type', 'msg', null, null, ['k' => 'é']);

        $this->assertSame('{"k":"é"}', $this->persisted[0]->getExtraParameters());
    }

    public function testStartedActionIsFlushed(): void
    {
        $this->logger()->start('type', []);

        $this->assertSame(1, $this->flushes);
    }

    public function testThePriorityDefaultsToTheInfoLevelName(): void
    {
        $this->logger()->log('type', 'msg');

        $this->assertSame('INFO', $this->persisted[0]->getPriority());
    }

    public function testAnErrorPriorityIsKeptByName(): void
    {
        $this->logger()->log('type', 'msg', null, 'ERROR');

        $this->assertSame('ERROR', $this->persisted[0]->getPriority());
    }

    public function testUpdateStoresArrayExtraParametersAsJson(): void
    {
        $logger = $this->logger();
        $logger->start('type', []);
        $logger->update('changed', null, null, ['a' => 'á']);

        $this->assertSame('{"a":"á"}', $this->persisted[0]->getExtraParameters());
    }

    public function testAUserWithoutAnIdMethodIsLoggedWithoutAnId(): void
    {
        $storage = new TokenStorage();
        $storage->setToken(new UsernamePasswordToken(
            new InMemoryUser('jane', null, ['ROLE_USER']),
            'main',
            ['ROLE_USER'],
        ));
        $logger = $this->logger();
        new ReflectionProperty($logger, 'tokenStorage')->setValue($logger, $storage);

        $logger->log('type', 'msg');

        $this->assertNull($this->persisted[0]->getUserId());
        $this->assertSame('jane', $this->persisted[0]->getUsername());
        $this->assertSame(InMemoryUser::class, $this->persisted[0]->getUserClass());
    }

    private function logger(string $enabled = 'always', bool $debug = false, ?Request $request = null): ActionLogger
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('persist')->willReturnCallback(function (object $o): void {
            $this->persisted[] = $o;
        });
        $em->method('flush')->willReturnCallback(function (): void {
            ++$this->flushes;
        });

        $doctrine = $this->createStub(Registry::class);
        $doctrine->method('getManager')->willReturn($em);

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $params = [], ?string $domain = null): string => sprintf('%s|%s|%s', $domain, $id, json_encode($params))
        );

        $requests = new RequestStack();
        if ($request) {
            $requests->push($request);
        }

        return new ActionLogger(
            $doctrine,
            new TokenStorage(),
            $translator,
            $requests,
            $this->createStub(AuthorizationCheckerInterface::class),
            $debug,
            'ident',
            'logger',
            $enabled
        );
    }
}
