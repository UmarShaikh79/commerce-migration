<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Validator;

/**
 * A rewritten template may change words and markup, but may run nothing our template does not already run.
 */
class TemplateValidator
{
    private const NAMES = [T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED];
    private const RUNS = [T_EVAL, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_NEW];

    /**
     * @param string $ours Our template.
     * @param string $new The proposed template.
     * @param string $module Commerce module the theme overrode, without the vendor.
     * @return string[] Problems; none when the proposal may be shown to a person.
     */
    public function validate(string $ours, string $new, string $module): array
    {
        if (trim($new) === '') {
            return ['The template is empty.'];
        }

        $problems = [];
        foreach (array_diff($this->runs($new), $this->runs($ours), ['__']) as $name) {
            $problems[] = 'Adds a call: ' . $name;
        }

        if (substr_count(strtolower($new), '<script') > substr_count(strtolower($ours), '<script')) {
            $problems[] = 'Adds a script.';
        }

        if (preg_match('#Magento(_|\\\\)' . preg_quote($module, '#') . '\b#', $new) === 1) {
            $problems[] = 'Still names the Commerce module.';
        }

        if (!$this->parses($new)) {
            $problems[] = 'PHP syntax error.';
        }

        return $problems;
    }

    /**
     * @return string[] Names of everything the template calls, includes or creates.
     */
    private function runs(string $code): array
    {
        $tokens = [];
        foreach (\PhpToken::tokenize($code) as $token) {
            if (!$token->isIgnorable()) {
                $tokens[] = $token;
            }
        }

        $found = [];
        foreach ($tokens as $index => $token) {
            if ($token->is(self::RUNS)) {
                $found[] = strtolower($token->text);
            }

            if ($token->text === '`') {
                $found[] = '`';
            }

            if (($tokens[$index + 1]->text ?? '') !== '(') {
                continue;
            }

            if ($token->is(self::NAMES)) {
                $found[] = strtolower(ltrim($token->text, '\\'));
            }

            if ($token->is(T_VARIABLE) || $token->text === ')' || $token->text === ']') {
                $found[] = 'call through a value';
            }
        }

        return array_values(array_unique($found));
    }

    private function parses(string $code): bool
    {
        try {
            \PhpToken::tokenize($code, TOKEN_PARSE);
        } catch (\ParseError $error) {
            return false;
        }

        return true;
    }
}
