<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Stage;

use CommerceMigration\Exception\VerifyException;

/**
 * One database stage at a time for one migration. The lock goes when the process ends, so a crash leaves none.
 */
class StageLock
{
    /**
     * @param string $statusFile The lock sits beside it.
     * @return resource Keep it until the stage is over.
     * @throws VerifyException
     */
    public function acquire(string $statusFile)
    {
        $directory = dirname($statusFile);
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $handle = fopen($directory . '/stage.lock', 'c');
        if ($handle === false || !flock($handle, LOCK_EX | LOCK_NB)) {
            throw new VerifyException('Another run is working on this migration. Wait for it to finish.');
        }

        return $handle;
    }
}
