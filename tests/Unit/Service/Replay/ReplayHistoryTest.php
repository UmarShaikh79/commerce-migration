<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Replay;

use CommerceMigration\Service\Replay\ReplayHistory;
use PHPUnit\Framework\TestCase;

/**
 * Rehearsed means two passes in a row.
 */
final class ReplayHistoryTest extends TestCase
{
    public function testNeedsTwoPassesInARow(): void
    {
        $file = sys_get_temp_dir() . '/history-' . uniqid() . '.yaml';
        $history = new ReplayHistory();

        $history->add($file, true, []);
        self::assertFalse($history->isRehearsed($file));
        $history->add($file, false, []);
        $history->add($file, true, []);
        self::assertFalse($history->isRehearsed($file));
        $history->add($file, true, []);
        self::assertTrue($history->isRehearsed($file));
    }
}
