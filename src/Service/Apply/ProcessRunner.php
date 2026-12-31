<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Apply;

/**
 * Runs one program in a folder, without a shell.
 */
class ProcessRunner
{
    /**
     * @param string[] $command
     * @param string $directory
     * @return array{0: int, 1: string} Exit code and everything it printed.
     */
    public function run(array $command, string $directory): array
    {
        $log = (string) tempnam(sys_get_temp_dir(), 'run');
        $streams = [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']];
        $process = proc_open($command, $streams, $pipes, $directory);
        $code = is_resource($process) ? proc_close($process) : 1;
        $output = trim((string) file_get_contents($log));
        unlink($log);

        return [$code, $output];
    }
}
