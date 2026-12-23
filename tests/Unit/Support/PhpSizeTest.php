<?php

namespace Tests\Unit\Support;

use App\Support\PhpSize;
use PHPUnit\Framework\TestCase;

class PhpSizeTest extends TestCase
{
    public function test_converts_php_ini_sizes_to_bytes(): void
    {
        $this->assertSame(2 * 1024 * 1024, PhpSize::toBytes('2M'));
        $this->assertSame(256 * 1024 * 1024, PhpSize::toBytes('256M'));
        $this->assertSame(1024 * 1024 * 1024, PhpSize::toBytes('1G'));
        $this->assertSame(512 * 1024, PhpSize::toBytes('512K'));
        $this->assertSame(1024, PhpSize::toBytes('1024'));
        $this->assertSame(-1, PhpSize::toBytes('-1'));
        $this->assertSame(0, PhpSize::toBytes(''));
    }
}
