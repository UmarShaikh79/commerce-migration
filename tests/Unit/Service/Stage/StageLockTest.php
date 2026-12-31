<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Stage;

use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Service\Stage\StageLock;
use PHPUnit\Framework\TestCase;

/**
 * A second run on the same migration is refused.
 */
final class StageLockTest extends TestCase
{
    public function testRefusesASecondRun(): void
    {
        $file = sys_get_temp_dir() . '/lock-' . uniqid() . '/status.yaml';
        $first = (new StageLock())->acquire($file);

        $this->expectException(VerifyException::class);
        (new StageLock())->acquire($file);
    }
}
