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

    /** The form setup:di:compile uses for what it finds itself. It names no line. */
    private const COMPILE = '#(Incompatible argument type[^\n]*?|Miss(?:ed|ing) required argument[^\n]*?);?\s*File:\s*(/\S+\.php)#';

    /** The form for a class that does not load while compile reads it: the file first, then the words. */
    private const UNLOADABLE = '#There is an error in (?<file>/\S+\.php) at line: (?<line>\d+)\s+(?<words>.+?)(?=\#0|$)#m';

    /** Compile and code generation name the class they failed on far above the end of what is printed. */
    private const NAMED = '#^[ \t]*(?:Class \S+ generation error|Impossible to process constructor argument .+? class\b)#m';

    /**
     * @param string $output
     * @param string $project
     * @return CompileError Without a file when none could be read.
     */
    public function execute(string $output, string $project): CompileError
    {
        $error = new CompileError();
        if (preg_match(self::UNLOADABLE, $output, $found) === 1) {
            $match = [$found[0], $found['words'], $found['file'], $found['line']];
        } elseif (preg_match(self::FATAL, $output, $match) !== 1 && preg_match(self::COMPILE, $output, $match) !== 1) {
            $words = preg_match(self::NAMED, $output, $named) === 1 ? trim($named[0]) : substr($output, -600);

            return $error->setMessage(trim($words));
        }

        $root = realpath($project) . '/';
        $file = (string) realpath($match[2]);
        // The log puts its own date and level before the words of the error.
        $error->setMessage(trim($match[1]))->setLine((int) ($match[3] ?? 1));
        if (!str_starts_with($file, $root)) {
            return $error;
        }

        return $error->setFile(substr($file, strlen($root)));
    }
}
