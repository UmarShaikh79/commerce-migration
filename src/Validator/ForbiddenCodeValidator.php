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
 * Rejects risky constructs that the replacement adds compared with the original lines.
 * A block list cannot catch everything, so every patch still needs human approval.
 */
class ForbiddenCodeValidator implements PatchValidatorInterface
{
    private const FORBIDDEN_NAMES = [
        'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen', 'pcntl_exec',
        'call_user_func', 'call_user_func_array', 'create_function', 'assert',
        'file_get_contents', 'file_put_contents', 'fopen', 'unlink', 'rename', 'copy', 'chmod', 'mail',
        'fsockopen', 'stream_socket_client', 'curl_init', 'curl_exec', 'unserialize', 'base64_decode',
        'getenv', 'putenv',
    ];

    private const FORBIDDEN_TOKENS = [
        T_EVAL => 'eval',
        T_INCLUDE => 'include',
        T_INCLUDE_ONCE => 'include_once',
        T_REQUIRE => 'require',
        T_REQUIRE_ONCE => 'require_once',
        T_CLOSE_TAG => 'closing PHP tag',
        T_INLINE_HTML => 'inline output',
    ];

    private const SQL_PATTERN = '/\b(insert\s+into|delete\s+from|update\s+\S+\s+set|drop\s+table|truncate\s|alter\s+table)/i';

    public function validate(Rule $rule, PatchContext $context): array
    {
        $before = $this->count($context->getOriginalCode());
        $problems = [];
        foreach ($this->count($context->getNewCode()) as $construct => $count) {
            if ($count <= ($before[$construct] ?? 0)) {
                continue;
            }

            $problems[] = 'Adds forbidden construct: ' . $construct;
        }

        return $problems;
    }

    /**
     * @return array<string, int>
     */
    private function count(string $code): array
    {
        $found = [];
        $previous = null;
        foreach (\PhpToken::tokenize("<?php\n" . $code) as $token) {
            if ($token->isIgnorable()) {
                continue;
            }

            $construct = $this->match($token, $previous);
            $previous = $token;
            if ($construct === null) {
                continue;
            }

            $found[$construct] = ($found[$construct] ?? 0) + 1;
        }

        return $found;
    }

    private function match(\PhpToken $token, ?\PhpToken $previous): ?string
    {
        if (isset(self::FORBIDDEN_TOKENS[$token->id])) {
            return self::FORBIDDEN_TOKENS[$token->id];
        }

        if ($token->text === '`') {
            return 'shell backticks';
        }

        if ($this->isVariableCall($token, $previous)) {
            return 'variable function call';
        }

        if ($token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE])) {
            return preg_match(self::SQL_PATTERN, $token->text) === 1 ? 'raw SQL' : null;
        }

        if (!$token->is([T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED])) {
            return null;
        }

        if (str_contains($token->text, 'ObjectManager')) {
            return 'ObjectManager';
        }

        $name = strtolower(ltrim($token->text, '\\'));

        return in_array($name, self::FORBIDDEN_NAMES, true) ? $name : null;
    }

    private function isVariableCall(\PhpToken $token, ?\PhpToken $previous): bool
    {
        if ($token->text !== '(') {
            return false;
        }

        if ($previous === null) {
            return false;
        }

        return $previous->is(T_VARIABLE);
    }
}
