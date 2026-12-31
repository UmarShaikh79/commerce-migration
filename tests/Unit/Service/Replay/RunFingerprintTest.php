<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Replay;

use CommerceMigration\Service\Replay\ReplayHistory;
use CommerceMigration\Service\Replay\RunFingerprint;
use PHPUnit\Framework\TestCase;

/**
 * Two passes count only when nothing changed between them.
 */
class RunFingerprintTest extends TestCase
{
    private string $plan;
    private string $history;

    protected function setUp(): void
    {
        $this->plan = (string) tempnam(sys_get_temp_dir(), 'plan');
        $this->history = (string) tempnam(sys_get_temp_dir(), 'history');
        unlink($this->history);
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter([$this->plan, $this->history], 'is_file'));
    }

    public function testAChangedDecisionStartsOver(): void
    {
        $fingerprint = new RunFingerprint(dirname(__DIR__, 4));
        $history = new ReplayHistory();
        $history->add($this->history, true, [], $fingerprint->execute($this->plan, []));
        file_put_contents($this->plan, 'changed');
        $history->add($this->history, true, [], $fingerprint->execute($this->plan, []));

        self::assertSame(['decisions'], $history->changed($this->history));
        self::assertFalse($history->isRehearsed($this->history));

        $history->add($this->history, true, [], $fingerprint->execute($this->plan, []));
        self::assertTrue($history->isRehearsed($this->history));
    }
}
