<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Validator;

use CommerceMigration\Data\PatchContext;
use CommerceMigration\Data\Rule;

/**
 * Runs php -l on the patched file through standard input, so nothing is written or executed.
 */
class SyntaxValidator implements PatchValidatorInterface
{
    public function validate(Rule $rule, PatchContext $context): array
    {
        $pipes = [];
        $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open([PHP_BINARY, '-n', '-l'], $spec, $pipes);
        if (!is_resource($process)) {
            return ['Could not start the PHP syntax check.'];
        }

        fwrite($pipes[0], $context->getPatchedFile());
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        if (proc_close($process) !== 0) {
            return ['Patched file has a PHP syntax error.'];
        }

        return [];
    }
}
