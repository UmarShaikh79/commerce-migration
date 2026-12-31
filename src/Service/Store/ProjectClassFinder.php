<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Store;

use CommerceMigration\Exception\VerifyException;

/**
 * Asks an installed project which class names it cannot create.
 */
class ProjectClassFinder
{
    private string $phpBinary;

    private string $script;

    public function __construct(string $phpBinary, string $script)
    {
        $this->phpBinary = $phpBinary;
        $this->script = $script;
    }

    /**
     * @param string $projectDir
     * @param string[] $classes
     * @return string[] Those that do not exist.
     * @throws VerifyException
     */
    public function missing(string $projectDir, array $classes): array
    {
        $command = [$this->phpBinary, '-d', 'memory_limit=-1', $this->script, $projectDir];
        $pipes = [];
        $process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']], $pipes);
        if ($process === false) {
            throw new VerifyException('Could not start PHP for the project.');
        }

        fwrite($pipes[0], implode("\n", $classes));
        fclose($pipes[0]);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if (proc_close($process) !== 0) {
            throw new VerifyException('The project could not be loaded to look for classes.');
        }

        return array_values(array_filter(explode("\n", $output)));
    }
}
