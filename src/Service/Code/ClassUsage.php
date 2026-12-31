<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

/**
 * Reads which class a file declares, and which classes it extends or creates, with their full names.
 */
class ClassUsage
{
    private const NAMES = [T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED];

    /**
     * @param string $source
     * @return string Full name of the class declared, or empty.
     */
    public function declared(string $source): string
    {
        $tokens = $this->tokens($source);
        foreach ($tokens as $index => $token) {
            if (!$token->is(T_CLASS)) {
                continue;
            }

            $next = $tokens[$index + 1] ?? null;
            if ($next === null) {
                continue;
            }

            if ($next->is(T_STRING)) {
                return ltrim($this->namespace($tokens) . '\\' . $next->text, '\\');
            }
        }

        return '';
    }

    /**
     * @param string $source
     * @return string[] Classes this file extends.
     */
    public function parents(string $source): array
    {
        return $this->following($source, T_EXTENDS);
    }

    /**
     * @param string $source
     * @return string[] Classes this file creates with "new".
     */
    public function created(string $source): array
    {
        return $this->following($source, T_NEW);
    }

    /**
     * @return string[]
     */
    private function following(string $source, int $keyword): array
    {
        $tokens = $this->tokens($source);
        $namespace = $this->namespace($tokens);
        $imports = $this->imports($tokens);
        $names = [];
        foreach ($tokens as $index => $token) {
            if (!$token->is($keyword)) {
                continue;
            }

            $next = $tokens[$index + 1] ?? null;
            if ($next === null) {
                continue;
            }

            if ($next->is(self::NAMES)) {
                $names[] = $this->resolve($next->text, $namespace, $imports);
            }
        }

        return $names;
    }

    private function resolve(string $name, string $namespace, array $imports): string
    {
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        $parts = explode('\\', $name, 2);
        if (isset($imports[$parts[0]])) {
            $parts[0] = $imports[$parts[0]];

            return implode('\\', $parts);
        }

        return ltrim($namespace . '\\' . $name, '\\');
    }

    /**
     * @return \PhpToken[]
     */
    private function tokens(string $source): array
    {
        $tokens = [];
        foreach (\PhpToken::tokenize($source) as $token) {
            if (!$token->isIgnorable()) {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function namespace(array $tokens): string
    {
        foreach ($tokens as $index => $token) {
            if ($token->is(T_NAMESPACE)) {
                return $tokens[$index + 1]->text;
            }
        }

        return '';
    }

    /**
     * Imports above the class, including grouped ones.
     *
     * @param \PhpToken[] $tokens
     * @return array<string, string> Short name => full name.
     */
    private function imports(array $tokens): array
    {
        $code = '';
        foreach ($tokens as $token) {
            if ($token->is([T_CLASS, T_INTERFACE, T_TRAIT])) {
                break;
            }

            $code .= $token->text . ' ';
        }

        preg_match_all('#\buse\s+([^;]+);#', $code, $statements);
        $imports = [];
        foreach ($statements[1] as $statement) {
            $imports += $this->statement($statement);
        }

        return $imports;
    }

    /**
     * @return array<string, string>
     */
    private function statement(string $statement): array
    {
        $prefix = '';
        if (preg_match('#^(\S+?)\s*\\\\?\s*\{(.+)\}\s*$#', $statement, $group) === 1) {
            $prefix = rtrim($group[1], '\\') . '\\';
            $statement = $group[2];
        }

        $imports = [];
        foreach (explode(',', $statement) as $entry) {
            $words = preg_split('#\s+#', trim($entry)) ?: [];
            if ($words[0] === '') {
                continue;
            }

            $full = $prefix . ltrim($words[0], '\\');
            $segments = explode('\\', $full);
            $imports[$words[2] ?? end($segments)] = $full;
        }

        return $imports;
    }
}
