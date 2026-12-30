<?php

namespace Hgabka\LoggerBundle\Tests\Admin;

use Hgabka\LoggerBundle\Admin\LogExceptionAdmin;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class LogExceptionAdminTest extends TestCase
{
    public function testTheSecretsOfOldRowsAreNotShown(): void
    {
        $admin = new LogExceptionAdmin();

        $this->assertStringNotContainsString('hunter2', (string) $admin->maskData('{"_password":"hunter2","a":1}'));
        $this->assertSame('***', $admin->maskData('{"_password":"hunt'), 'A truncated JSON is not shown');
        $this->assertNull($admin->maskData('[]'));
        $this->assertNull($admin->maskData(null));
    }
}
