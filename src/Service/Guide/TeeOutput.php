<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

use Symfony\Component\Console\Output\Output;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows what a step prints as it prints it, and remembers it.
 */
class TeeOutput extends Output
{
    private OutputInterface $target;

    private string $printed = '';

    public function __construct(OutputInterface $target)
    {
        parent::__construct($target->getVerbosity(), $target->isDecorated(), $target->getFormatter());
        $this->target = $target;
    }

    public function getPrinted(): string
    {
        return $this->printed;
    }

    protected function doWrite(string $message, bool $newline): void
    {
        $this->printed .= $message . ($newline ? "\n" : '');
        $this->target->write($message, $newline, OutputInterface::OUTPUT_RAW);
    }
}
