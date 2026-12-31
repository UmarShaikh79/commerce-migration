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
 * Getting past an error must not be done by emptying or reshaping the method: it keeps its name, parameters,
 * visibility and every call it made, hides nothing and returns what it promises.
 */
class MethodIntactValidator implements PatchValidatorInterface
{
    /**
     * @return string[]
     */
    public function validate(Rule $rule, PatchContext $context): array
    {
        $before = $this->tokens($context->getOriginalCode());
        $after = $this->tokens($context->getNewCode());

        return [
            ...$this->shape($before, $after),
            ...$this->lostCalls($before, $after),
            ...$this->lostProperties($before, $after),
            ...$this->hiding($before, $after),
            ...$this->missingReturn($context->getNewCode()),
        ];
    }

    /**
     * @return \PhpToken[] Without spaces and comments, so that commented out code counts as gone.
     */
    private function tokens(string $code): array
    {
        $tokens = \PhpToken::tokenize("<?php\n" . $code);

        return array_values(array_filter($tokens, static fn (\PhpToken $token): bool => !$token->isIgnorable()));
    }

    private function shape(array $before, array $after): array
    {
        $old = $this->signature($before);
        if ($old === []) {
            return [];
        }

        $new = $this->signature($after);
        if ($new === []) {
            return ['The method is gone.'];
        }

        $problems = [];
        if ($old[0] !== $new[0]) {
            $problems[] = 'The method was renamed.';
        }

        if (array_diff($old[1], $new[1]) !== []) {
            $problems[] = 'A parameter was removed or renamed.';
        }

        if ($this->has($before, T_PUBLIC) && !$this->has($after, T_PUBLIC)) {
            $problems[] = 'The method is no longer public.';
        }

        return $problems;
    }

    /**
     * @return array{0: string, 1: string[]}|array{} Name and parameter variables of the first method.
     */
    private function signature(array $tokens): array
    {
        $count = count($tokens);
        for ($index = 0; $index < $count; $index++) {
            if (!$tokens[$index]->is(T_FUNCTION)) {
                continue;
            }

            $parameters = [];
            for ($next = $index + 2; $next < $count && !$tokens[$next]->is([')', '{']); $next++) {
                if ($tokens[$next]->is(T_VARIABLE)) {
                    $parameters[] = $tokens[$next]->text;
                }
            }

            return [$tokens[$index + 1]->text, $parameters];
        }

        return [];
    }

    private function lostCalls(array $before, array $after): array
    {
        $lost = array_diff($this->calls($before), $this->calls($after));

        return array_map(static fn (string $name): string => 'Removes a call: ' . $name, array_values($lost));
    }

    private function lostProperties(array $before, array $after): array
    {
        $lost = array_diff($this->properties($before), $this->properties($after));

        return array_map(static fn (string $name): string => 'Removes the use of: ' . $name, array_values($lost));
    }

    /**
     * @return string[] Properties read or written on an object.
     */
    private function properties(array $tokens): array
    {
        $properties = [];
        foreach ($tokens as $index => $token) {
            if (!$token->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR]) || !isset($tokens[$index + 2])) {
                continue;
            }

            if (!$tokens[$index + 2]->is('(')) {
                $properties[] = $tokens[$index + 1]->text;
            }
        }

        return array_unique($properties);
    }

    /**
     * @return string[] Names that are followed by an opening bracket, apart from the method's own.
     */
    private function calls(array $tokens): array
    {
        $calls = [];
        foreach ($tokens as $index => $token) {
            if (!$token->is(T_STRING) || !isset($tokens[$index + 1]) || !$tokens[$index + 1]->is('(')) {
                continue;
            }

            if ($index > 0 && $tokens[$index - 1]->is(T_FUNCTION)) {
                continue;
            }

            $calls[] = strtolower($token->text);
        }

        return array_unique($calls);
    }

    private function hiding(array $before, array $after): array
    {
        $problems = [];
        foreach ([T_EXIT => 'exit', ord('@') => '@', T_CATCH => 'catch', T_GOTO => 'goto'] as $kind => $name) {
            if ($this->count($after, $kind) > $this->count($before, $kind)) {
                $problems[] = 'Adds ' . $name . ', which can hide the error.';
            }
        }

        return $problems;
    }

    /**
     * Compiling does not notice a method that promises a value and returns none; running it would.
     */
    private function missingReturn(string $code): array
    {
        if (preg_match('#\)\s*:\s*\??(int|string|bool|float|array)\b#', $code) !== 1) {
            return [];
        }

        if ($this->has($this->tokens($code), T_RETURN) || $this->has($this->tokens($code), T_THROW)) {
            return [];
        }

        return ['The method declares a return type and returns nothing.'];
    }

    private function has(array $tokens, int $kind): bool
    {
        return $this->count($tokens, $kind) > 0;
    }

    private function count(array $tokens, int $kind): int
    {
        return count(array_filter($tokens, static fn (\PhpToken $token): bool => $token->id === $kind));
    }
}
