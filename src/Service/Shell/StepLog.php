<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Shell;

use Symfony\Component\Console\Output\Output;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Keeps everything a step prints in its log, and shows only the lines that say how far it is or what it found.
 */
class StepLog extends Output
{
    private const SHOWN = '/^\s*(Step |Running |Checking |Restoring |Adding |Stops |Will remove|Nothing |ok |BLOCKER|'
        . 'Two rehearsals)|passed\s*$|FAILED|accepted|[Ee]rror| took /';

    private OutputInterface $window;

    private string $file;

    private string $waiting = '';

    public function __construct(OutputInterface $window, string $file)
    {
        parent::__construct(OutputInterface::VERBOSITY_NORMAL, false);
        $this->window = $window;
        $this->file = $file;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0700, true);
        }
    }

    protected function doWrite(string $message, bool $newline): void
    {
        $this->waiting .= $message . ($newline ? "\n" : '');
        $end = strrpos($this->waiting, "\n");
        if ($end === false) {
            return;
        }

        $lines = substr($this->waiting, 0, $end + 1);
        $this->waiting = substr($this->waiting, $end + 1);
        file_put_contents($this->file, $lines, FILE_APPEND);
        foreach (explode("\n", rtrim($lines, "\n")) as $line) {
            if (preg_match(self::SHOWN, $line) === 1) {
                $this->window->writeln('  ' . substr($line, 0, 110), OutputInterface::OUTPUT_RAW);
            }
        }
    }
}
