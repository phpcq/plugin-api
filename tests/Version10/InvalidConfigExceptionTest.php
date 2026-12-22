<?php

declare(strict_types=1);

namespace Phpcq\PluginApi\Test\Version10;

use Phpcq\PluginApi\Version10\Exception\Exception;
use Phpcq\PluginApi\Version10\Exception\InvalidConfigurationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InvalidConfigurationException::class)]
final class InvalidConfigExceptionTest extends TestCase
{
    public function testInstantiation(): void
    {
        $exception = new InvalidConfigurationException();

        $this->assertInstanceOf(Exception::class, $exception);
    }
}
