<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

/**
 * The lines of the method that holds a given line, so that a fix can change all of it and nothing else.
 */
class MethodRange
{
    /**
     * @param string $source
     * @param int $line
     * @return int[] First and last line. The line itself when no method holds it.
     */
    public function execute(string $source, int $line): array
    {
        $start = 0;
        $depth = 0;
        $opened = false;
        foreach (\PhpToken::tokenize($source) as $token) {
            if ($token->is(T_FUNCTION) && $start === 0) {
                $start = $token->line;
                $depth = 0;
                $opened = false;
                continue;
            }

            if ($start === 0) {
                continue;
            }

            if ($token->is(['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $depth++;
                $opened = true;
                continue;
            }

            // A method without a body ends at its semicolon.
            $ends = $token->is(';') && !$opened;
            if ($token->is('}')) {
                $depth--;
                $ends = $depth === 0;
            }

            if (!$ends) {
                continue;
            }

            if ($line >= $start && $line <= $token->line) {
                return [$start, $token->line];
            }

            $start = 0;
        }

        return [$line, $line];
    }
}
