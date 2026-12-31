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
 * Errors with one right answer are fixed by rule, without the model. A rule that is not sure answers nothing.
 */
class KnownFix
{
    private const DYNAMIC = '#^Creation of dynamic property \\S+::\\$(\\w+) is deprecated$#';
    private const COMMAND = '#^Declaration of \\S+::execute\\(.*\\) must be compatible with '
        . 'Symfony\\\\Component\\\\Console\\\\Command\\\\Command::execute\\(.*\\): int$#';

    /** What may stand after "return" in a command and still mean the same once it returns a number. */
    private const NOTHING = ['', 'null', '$this'];
    private const NUMBERS = '#^(\\d+|\\\\?[\\w\\\\]+::(SUCCESS|FAILURE|INVALID|RETURN_SUCCESS|RETURN_FAILURE))$#';

    public function __construct(private readonly MethodRange $methods)
    {
    }

    /**
     * @param string $project
     * @param CompileError $error
     * @return array{0: string, 1: string}|null The new file content and what was done.
     */
    public function execute(string $project, CompileError $error): ?array
    {
        if (!str_starts_with($error->getFile(), 'app/code/')) {
            return null;
        }

        $source = (string) file_get_contents($project . '/' . $error->getFile());
        if (preg_match(self::DYNAMIC, $error->getMessage(), $match) === 1) {
            return $this->declareProperty($source, $match[1]);
        }

        if (preg_match(self::COMMAND, $error->getMessage()) === 1) {
            return $this->returnExitCode($source, $error->getLine());
        }

        return null;
    }

    private function declareProperty(string $source, string $name): ?array
    {
        // Public is what a property that was never declared is.
        $declaration = "\n    /** @var mixed */\n    public \$" . $name . ";\n";
        $changed = preg_replace_callback(
            '#^(?:abstract\\s+|final\\s+)?class\\s[^{]*\\{#m',
            static fn (array $class): string => $class[0] . $declaration,
            $source,
            1,
            $count
        );
        if ($count !== 1) {
            return null;
        }

        return [(string) $changed, 'Declared the property $' . $name . ' (rule, no model).'];
    }

    /**
     * A console command has to return its exit code on 2.4.9.
     */
    private function returnExitCode(string $source, int $line): ?array
    {
        [$first, $last] = $this->methods->execute($source, $line);
        $lines = explode("\n", $source);
        $method = implode("\n", array_slice($lines, $first - 1, $last - $first + 1));
        $changed = $this->withExitCode($method);
        if ($changed === null) {
            return null;
        }

        array_splice($lines, $first - 1, $last - $first + 1, explode("\n", $changed));

        return [implode("\n", $lines), 'The command returns its exit code (rule, no model).'];
    }

    private function withExitCode(string $method): ?string
    {
        $tokens = \PhpToken::tokenize("<?php\n" . $method);
        // A closure inside has returns of its own, which must not be touched.
        if (count(array_filter($tokens, static fn (\PhpToken $token): bool => $token->is(T_FUNCTION))) !== 1) {
            return null;
        }

        $sure = true;
        $changed = preg_replace_callback(
            '#\\breturn\\b\\s*([^;]*);#',
            function (array $return) use (&$sure): string {
                $value = trim($return[1]);
                if (in_array($value, self::NOTHING, true)) {
                    return 'return 0;';
                }

                $sure = $sure && preg_match(self::NUMBERS, $value) === 1;

                return $return[0];
            },
            $method
        );
        if (!$sure) {
            return null;
        }

        $changed = (string) preg_replace(
            '#(\\bfunction\\s+execute\\s*\\([^)]*\\))(\\s*:\\s*\\??[\\w\\\\]+)?#',
            '$1: int',
            (string) $changed,
            1
        );
        if (preg_match('#\\b(return|throw)\\b[^;{}]*;\\s*\\}\\s*$#', $changed) === 1) {
            return $changed;
        }

        return (string) preg_replace('#\\n([ \\t]*)\\}\\s*$#', "\n\n$1    return 0;\n$1}", $changed);
    }
}
