<?php

namespace Hgabka\LoggerBundle\Tests\Helper;

use Hgabka\LoggerBundle\Helper\SensitiveDataMasker;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class SensitiveDataMaskerTest extends TestCase
{
    public function testSecretsAreHiddenAtAnyDepth(): void
    {
        $this->assertSame(
            ['_password' => '***', 'form' => ['plainPassword' => '***', 'email' => 'a@b.hu', '_token' => '***'], 'passenger' => 2],
            SensitiveDataMasker::mask(['_password' => 'x', 'form' => ['plainPassword' => ['first' => 'x', 'second' => 'x'], 'email' => 'a@b.hu', '_token' => 't'], 'passenger' => 2])
        );
    }
}
