<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\CompileError;

/**
 * Reads the first error out of what bin/magento printed.
 */
class ErrorParser
{
    /** Magento stops on deprecations and warnings too, and prints them without "error". */
    private const FATAL = '#(?:Fatal error|Parse error|Deprecated Functionality|Warning|Notice):\s+'
        . '(.+?) in (/\S+\.php) on line (\d+)#';

    /**
     * @param string $output
     * @param string $project
     * @return CompileError Without a file when none could be read.
     */
    public function execute(string $output, string $project): CompileError
    {
        $error = new CompileError();
        if (preg_match(self::FATAL, $output, $match) !== 1) {
            return $error->setMessage(trim(substr($output, -600)));
        }

        $root = realpath($project) . '/';
        $file = (string) realpath($match[2]);
        // The log puts its own date and level before the words of the error.
        $error->setMessage(trim($match[1]))->setLine((int) $match[3]);
        if (!str_starts_with($file, $root)) {
            return $error;
        }

        return $error->setFile(substr($file, strlen($root)));
    }
}
