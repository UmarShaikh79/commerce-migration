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
 * A change may not call anything the marked lines did not call, apart from what a key change needs.
 */
class AddedCallValidator implements PatchValidatorInterface
{
    private const MAY_BE_ADDED = ['getmigrationlinkfield', 'getdata', 'sprintf'];

    public function validate(Rule $rule, PatchContext $context): array
    {
        $before = $this->calls($context->getOriginalCode());
        $problems = [];
        foreach ($this->calls($context->getNewCode()) as $name => $count) {
            if (in_array($name, self::MAY_BE_ADDED, true)) {
                continue;
            }

            if ($count > ($before[$name] ?? 0)) {
                $problems[] = 'Adds a call: ' . $name;
            }
        }

        return $problems;
    }

    /**
     * @return array<string, int> Called or instantiated name => times.
     */
    private function calls(string $code): array
    {
        $tokens = [];
        foreach (\PhpToken::tokenize("<?php\n" . $code) as $token) {
            if (!$token->isIgnorable()) {
                $tokens[] = $token;
            }
        }

        $calls = [];
        foreach ($tokens as $index => $token) {
            $name = $this->calledName($tokens, $index);
            if ($name !== '') {
                $calls[$name] = ($calls[$name] ?? 0) + 1;
            }
        }

        return $calls;
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function calledName(array $tokens, int $index): string
    {
        $token = $tokens[$index];
        if ($token->is(T_NEW)) {
            return 'new';
        }

        $next = $tokens[$index + 1]->text ?? '';
        if ($next !== '(') {
            return '';
        }

        if (!$token->is([T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED])) {
            return '';
        }

        return strtolower(ltrim($token->text, '\\'));
    }
}
