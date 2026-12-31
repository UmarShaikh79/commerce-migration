<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Safety;

use CommerceMigration\Service\Safety\EnvironmentAddresses;
use CommerceMigration\Service\Safety\NetworkBlock;
use PHPUnit\Framework\TestCase;

/**
 * A test copy is cut off only where the system can do it and every server it needs is on this machine.
 */
class NetworkBlockTest extends TestCase
{
    public function testWhenACopyCanBeCutOff(): void
    {
        $project = sys_get_temp_dir() . '/block-' . bin2hex(random_bytes(6));
        mkdir($project . '/app/etc', 0700, true);
        $env = static fn (string $host): string => '<?php return ["db" => ["connection" => ["default" => ["host" => "'
            . $host . '"]]]];';
        file_put_contents($project . '/app/etc/env.php', $env('127.0.0.1:3306'));
        $block = new NetworkBlock(new EnvironmentAddresses(), PHP_BINARY);

        self::assertSame('', $block->problem($project));
        self::assertSame(PHP_BINARY, $block->wrap(['php'])[0]);
        self::assertStringContainsString(
            'no sandbox-exec',
            (new NetworkBlock(new EnvironmentAddresses(), $project . '/none'))->problem($project)
        );

        // A second file, because PHP may keep the first one compiled.
        mkdir($project . '/other/app/etc', 0700, true);
        file_put_contents($project . '/other/app/etc/env.php', $env('database-container'));
        self::assertStringContainsString('database-container', $block->problem($project . '/other'));
        exec('rm -rf ' . escapeshellarg($project));
    }
}
