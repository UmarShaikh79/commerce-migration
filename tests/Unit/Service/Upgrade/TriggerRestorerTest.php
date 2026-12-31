<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Upgrade\TriggerResource;
use CommerceMigration\Service\Upgrade\TriggerRestorer;
use PHPUnit\Framework\TestCase;

/**
 * Scheduled indexers are switched off and on, and each must end up with a trigger.
 */
class TriggerRestorerTest extends TestCase
{
    public function testAMissingTriggerFails(): void
    {
        $resource = $this->createStub(TriggerResource::class);
        $resource->method('scheduledIndexers')->willReturn(['one', 'two']);
        $resource->method('triggerStatements')->willReturn(['INSERT IGNORE INTO `one_cl` (`entity_id`) VALUES (1)']);
        $commands = [];

        $result = (new TriggerRestorer())->execute($resource, function (array $arguments) use (&$commands): void {
            $commands[] = implode(' ', $arguments);
        });

        self::assertSame(['indexer:set-mode realtime one two', 'indexer:set-mode schedule one two'], $commands);
        self::assertSame(['two: updates on schedule and has no trigger'], $result->getFailures());
    }

    public function testAViewWithoutTablesNeedsNoTrigger(): void
    {
        $resource = $this->createStub(TriggerResource::class);
        $resource->method('scheduledIndexers')->willReturn(['words']);
        $resource->method('triggerStatements')->willReturn([]);

        $result = (new TriggerRestorer())->execute($resource, static function (): void {
        }, ['words']);

        self::assertSame([], $result->getFailures());
    }
}
