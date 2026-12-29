<?php

namespace Hgabka\LoggerBundle\Tests\Logger;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\ORMSetup;
use Hgabka\LoggerBundle\Entity\LogColumn;
use Hgabka\LoggerBundle\Helper\LoggableEntityInterface;
use Hgabka\LoggerBundle\Logger\ColumnLogger;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @coversNothing
 */
#[RequiresPhpExtension('pdo_sqlite')]
class ColumnLoggerHiddenFieldsTest extends TestCase
{
    public function testInsertSavesNeitherHiddenFieldsNorThePassword(): void
    {
        $logs = $this->log(ColumnLogger::MOD_TYPE_INSERT, [
            'email' => [null, 'a@b.hu'],
            'token' => [null, 'secret-token'],
            'jelszo' => [null, 'the-hash'],
        ]);

        $this->assertCount(1, $logs);
        $this->assertSame('email', $logs[0]->getField());
        $this->assertSame('{"email":"a@b.hu"}', $logs[0]->getData());
    }

    public function testPasswordChangeIsNotLogged(): void
    {
        $this->assertSame([], $this->log(ColumnLogger::MOD_TYPE_UPDATE, ['jelszo' => ['old-hash', 'the-hash']]));
    }

    public function testDeleteSavesNeitherHiddenFieldsNorThePassword(): void
    {
        $logs = $this->log(ColumnLogger::MOD_TYPE_DELETE);

        $this->assertSame('{"email":"a@b.hu"}', $logs[0]->getData());
    }

    /**
     * @param array<string, array{mixed, mixed}> $changes
     *
     * @return list<LogColumn>
     */
    private function log(string $action, array $changes = []): array
    {
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__], true);
        $config->enableNativeLazyObjects(true);
        $em = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config);

        $logger = new ColumnLogger(
            $this->createStub(Registry::class),
            new TokenStorage(),
            $this->createStub(TranslatorInterface::class),
            new RequestStack(),
            $this->createStub(AuthorizationCheckerInterface::class),
            false,
            'ident',
            'logger',
            'always',
        );

        return $logger->logColumns(new HiddenFieldsEntity(), $action, $em, $changes);
    }
}

#[ORM\Entity]
class HiddenFieldsEntity implements LoggableEntityInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(name: 'email')]
    private string $email = 'a@b.hu';

    #[ORM\Column(name: 'api_token')]
    private string $token = 'secret-token';

    #[ORM\Column(name: 'jelszo_hash')]
    private string $jelszo = 'the-hash';

    public function getPassword(): ?string
    {
        return $this->jelszo;
    }

    public function getLogFields(): ?array
    {
        return [];
    }

    public function getNotLogFields(): ?array
    {
        return ['token'];
    }
}
