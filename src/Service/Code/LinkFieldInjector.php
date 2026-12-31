<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Exception\PatchException;

/**
 * Gives a class a getMigrationLinkField() method and the MetadataPool it needs. The names are unlikely to
 * clash with a parent class, which a syntax check would not notice. Refuses anything it cannot do safely.
 */
class LinkFieldInjector
{
    private const TYPE = '\Magento\Framework\EntityManager\MetadataPool';

    public const METHOD_NAME = 'getMigrationLinkField';

    /** The way Magento itself adds a dependency to a class others build on. */
    private const LAZY_METHOD = "\n    private function getMigrationLinkField(string \$entityType): string\n    {\n"
        . "        \$this->migrationMetadataPool ??= \\Magento\\Framework\\App\\ObjectManager::getInstance()\n"
        . "            ->get(" . self::TYPE . "::class);\n\n"
        . "        return \$this->migrationMetadataPool->getMetadata(\$entityType)->getLinkField();\n    }\n";

    private const PARAMETER = self::TYPE . ' $migrationMetadataPool';

    private const PROPERTY = "\n    /** @var " . self::TYPE . " */\n    private \$migrationMetadataPool;\n";

    private const ASSIGNMENT = "\n        \$this->migrationMetadataPool = \$migrationMetadataPool;";

    private const METHOD = "\n    private function getMigrationLinkField(string \$entityType): string\n    {\n"
        . "        return \$this->migrationMetadataPool->getMetadata(\$entityType)->getLinkField();\n    }\n";

    /**
     * @param string $source
     * @return string The new source.
     */
    public function execute(string $source, bool $lazy = false): string
    {
        $tokens = $this->significant($source);
        $class = $this->classIndex($tokens);
        if (str_contains($source, 'function ' . self::METHOD_NAME . '(')) {
            throw new PatchException('The class already has a ' . self::METHOD_NAME . '() method.');
        }

        $open = $this->find($tokens, $class, '{');
        $close = $this->matching($tokens, $open);
        // A class whose constructor cannot safely change fetches the pool when it first needs it.
        $lazy = $lazy || $this->constructorMustStay($tokens, $class, $open);
        $insertions = $lazy ? [$tokens[$open]->pos + 1 => self::PROPERTY] : $this->injection($tokens, $class, $open);
        $position = $tokens[$close]->pos;
        $insertions[$position] = ($insertions[$position] ?? '') . ($lazy ? self::LAZY_METHOD : self::METHOD);

        krsort($insertions);
        foreach ($insertions as $position => $text) {
            $source = substr_replace($source, $text, $position, 0);
        }

        return $source;
    }

    /**
     * Whether the lines really call the method. A call written inside quotes is only text.
     *
     * @param string $code
     * @return bool
     */
    public function callsLinkField(string $code): bool
    {
        $tokens = $this->significant("<?php\n" . $code);
        $called = false;
        foreach ($tokens as $index => $token) {
            if ($token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE])) {
                if (str_contains($token->text, self::METHOD_NAME)) {
                    return false;
                }

                continue;
            }

            if ($token->text !== self::METHOD_NAME) {
                continue;
            }

            $object = $tokens[$index - 2]->text ?? '';
            $called = $called || $object === '$this';
        }

        return $called;
    }

    private function constructorMustStay(array $tokens, int $class, int $open): bool
    {
        if (($tokens[$class - 1]->text ?? '') === 'abstract') {
            return true;
        }

        if ($this->constructorIndex($tokens) !== null) {
            return false;
        }

        for ($index = $class; $index < $open; $index++) {
            if ($tokens[$index]->is(T_EXTENDS)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $source
     * @param int $line
     * @return string The whole function around the line, or nothing when the line is outside one.
     */
    public function functionAround(string $source, int $line): string
    {
        $tokens = $this->significant($source);
        foreach ($tokens as $index => $token) {
            if (!$token->is(T_FUNCTION) || $token->line > $line) {
                continue;
            }

            $last = $this->lastLine($tokens, $index);
            if ($line <= $last) {
                return implode("\n", array_slice(explode("\n", $source), $token->line - 1, $last - $token->line + 1));
            }
        }

        return '';
    }

    /**
     * Whether a file holds the call as text inside a quoted string, where it would never run.
     * A changed fragment can look right on its own, so this reads the whole file.
     *
     * @param string $source
     * @return bool
     */
    public function namedInString(string $source): bool
    {
        foreach ($this->significant($source) as $token) {
            $isText = $token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE]);
            if ($isText && str_contains($token->text, self::METHOD_NAME)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The innermost function around a line, from its start up to that line. Variables named there exist.
     *
     * @param string $source
     * @param int $line
     * @return string Empty when the line is in no function.
     */
    public function functionUpTo(string $source, int $line): string
    {
        $tokens = $this->significant($source);
        $start = null;
        foreach ($tokens as $index => $token) {
            if (!$token->is(T_FUNCTION)) {
                continue;
            }

            if ($token->line > $line) {
                break;
            }

            if ($line <= $this->lastLine($tokens, $index)) {
                $start = $token->line;
            }
        }

        if ($start === null) {
            return '';
        }

        return implode("\n", array_slice(explode("\n", $source), $start - 1, $line - $start + 1));
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function lastLine(array $tokens, int $function): int
    {
        for ($index = $function; $index < count($tokens); $index++) {
            if ($tokens[$index]->text === ';') {
                return $tokens[$function]->line;
            }

            if ($tokens[$index]->text === '{') {
                return $tokens[$this->matching($tokens, $index)]->line;
            }
        }

        return $tokens[$function]->line;
    }

    /**
     * Whether a line sits in a static function, where $this does not exist.
     *
     * @param string $source
     * @param int $line
     * @return bool
     */
    public function isStaticContext(string $source, int $line): bool
    {
        $tokens = $this->significant($source);
        foreach ($tokens as $index => $token) {
            if (!$token->is(T_STATIC)) {
                continue;
            }

            if (!$tokens[$index + 1]->is([T_FUNCTION, T_FN])) {
                continue;
            }

            $open = $this->find($tokens, $index, '{');
            $close = $this->matching($tokens, $open);
            if ($line < $token->line) {
                continue;
            }

            if ($line <= $tokens[$close]->line) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return \PhpToken[] Without whitespace and comments.
     */
    private function significant(string $source): array
    {
        $tokens = array_filter(\PhpToken::tokenize($source), fn (\PhpToken $token): bool => !$token->isIgnorable());

        return array_values($tokens);
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function classIndex(array $tokens): int
    {
        $classes = [];
        foreach ($tokens as $index => $token) {
            if (!$token->is(T_CLASS)) {
                continue;
            }

            $previous = $tokens[$index - 1]->text ?? '';
            if (in_array($previous, ['::', 'new'], true)) {
                continue;
            }

            $classes[] = $index;
        }

        if (count($classes) !== 1) {
            throw new PatchException('The file does not hold exactly one class.');
        }

        return $classes[0];
    }

    /**
     * @param \PhpToken[] $tokens
     * @return array<int, string> Position => text.
     */
    private function injection(array $tokens, int $class, int $open): array
    {
        $property = [$tokens[$open]->pos + 1 => self::PROPERTY];
        $constructor = $this->constructorIndex($tokens);
        if ($constructor === null) {
            return $this->newConstructor($tokens, $open);
        }

        $start = $this->find($tokens, $constructor, '(');
        $end = $this->matching($tokens, $start);
        $body = $this->find($tokens, $end, '{');

        return $property
            + $this->parameter($tokens, $start, $end)
            + [$tokens[$body]->pos + 1 => self::ASSIGNMENT];
    }

    /**
     * @param \PhpToken[] $tokens
     * @return array<int, string>
     */
    private function newConstructor(array $tokens, int $open): array
    {
        $constructor = "\n    public function __construct(" . self::PARAMETER . ")\n    {" . self::ASSIGNMENT
            . "\n    }\n";

        return [$tokens[$open]->pos + 1 => self::PROPERTY . $constructor];
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function constructorIndex(array $tokens): ?int
    {
        foreach ($tokens as $index => $token) {
            if ($token->text !== '__construct') {
                continue;
            }

            if ($tokens[$index - 1]->is(T_FUNCTION)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * The new argument goes before the first optional one, or at the end.
     *
     * @param \PhpToken[] $tokens
     * @return array<int, string>
     */
    private function parameter(array $tokens, int $start, int $end): array
    {
        $depth = 0;
        $first = $start + 1;
        for ($index = $start + 1; $index < $end; $index++) {
            $text = $tokens[$index]->text;
            $depth += in_array($text, ['(', '['], true) ? 1 : 0;
            $depth -= in_array($text, [')', ']'], true) ? 1 : 0;
            if ($depth !== 0) {
                continue;
            }

            if ($text === ',') {
                $first = $index + 1;
                continue;
            }

            if ($text === '=' || $tokens[$index]->is(T_ELLIPSIS)) {
                return [$tokens[$first]->pos => self::PARAMETER . ",\n        "];
            }
        }

        if ($end === $start + 1) {
            return [$tokens[$end]->pos => self::PARAMETER];
        }

        $last = $tokens[$end - 1];
        $separator = $last->text === ',' ? '' : ',';

        return [$last->pos + strlen($last->text) => $separator . "\n        " . self::PARAMETER];
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function find(array $tokens, int $from, string $text): int
    {
        for ($index = $from; $index < count($tokens); $index++) {
            if ($tokens[$index]->text === $text) {
                return $index;
            }
        }

        throw new PatchException('The file could not be read as a class.');
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function matching(array $tokens, int $open): int
    {
        $isBrace = $tokens[$open]->text === '{';
        $opening = $isBrace ? ['{', '{$', '${'] : ['('];
        $closing = $isBrace ? '}' : ')';
        $depth = 0;
        for ($index = $open; $index < count($tokens); $index++) {
            $text = $tokens[$index]->text;
            $depth += in_array($text, $opening, true) ? 1 : 0;
            $depth -= $text === $closing ? 1 : 0;
            if ($depth === 0) {
                return $index;
            }
        }

        throw new PatchException('The file could not be read as a class.');
    }
}
