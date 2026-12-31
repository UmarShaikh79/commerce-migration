<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Safety;

use CommerceMigration\Service\Safety\EnvironmentAddresses;
use PHPUnit\Framework\TestCase;

/**
 * Only addresses on this machine may stay in a test copy.
 */
class EnvironmentAddressesTest extends TestCase
{
    public function testOtherServersAreNamed(): void
    {
        $environment = [
            'db' => ['connection' => ['default' => ['host' => '127.0.0.1:33084', 'password' => 'a.b']]],
            'session' => ['redis' => ['host' => '/tmp/redis.sock']],
            'cache' => ['frontend' => ['default' => ['backend_options' => ['server' => 'redis', 'port' => '6379']]]],
            'queue' => ['amqp' => ['host' => 'mq.acme.com', 'user' => 'shop.user']],
            'http_cache_hosts' => [['host' => '10.1.2.3', 'port' => '80'], ['host' => 'shop.test']],
            'system' => ['default' => ['url' => 'https://acme.com']],
        ];

        self::assertSame(
            ['queue/amqp/host: mq.acme.com', 'http_cache_hosts/0/host: 10.1.2.3'],
            (new EnvironmentAddresses())->outside($environment)
        );
    }
}
