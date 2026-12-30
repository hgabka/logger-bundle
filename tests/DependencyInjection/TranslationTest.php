<?php

namespace Hgabka\LoggerBundle\Tests\DependencyInjection;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

use function dirname;

/**
 * @coversNothing
 */
class TranslationTest extends TestCase
{
    /**
     * Sonata makes the key of the breadcrumb of a list from the name of the class of the model.
     */
    #[DataProvider('languages')]
    public function testEveryAdminHasItsBreadcrumb(string $language): void
    {
        $translations = Yaml::parseFile(dirname(__DIR__, 2) . '/src/Resources/translations/logger.' . $language . '.yaml');

        foreach (['log_column', 'log_action', 'log_login', 'notify'] as $model) {
            $this->assertArrayHasKey('link_' . $model . '_list', $translations['breadcrumb']);
        }
    }

    public static function languages(): array
    {
        return [['hu'], ['en']];
    }
}
