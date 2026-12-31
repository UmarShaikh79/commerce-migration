<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Data\Finding;
use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Decides whether a class can be given the link field, and whether a proposed change may use it.
 */
class LinkFieldSafety
{
    private const LINK = '__MIGRATION_LINK__';

    /** @var \CommerceMigration\Service\Code\LinkFieldInjector */
    private LinkFieldInjector $injector;

    /** @var \CommerceMigration\Service\Code\ClassUsage */
    private ClassUsage $classUsage;

    /** @var \CommerceMigration\Service\Assess\ProjectFiles */
    private ProjectFiles $files;

    public function __construct(LinkFieldInjector $injector, ClassUsage $classUsage, ProjectFiles $files)
    {
        $this->injector = $injector;
        $this->classUsage = $classUsage;
        $this->files = $files;
    }

    /**
     * Why the file must go to a person, checked before the model is asked.
     *
     * @param string $root
     * @param string $file
     * @return string Empty when the class can be changed.
     */
    public function classProblem(string $root, string $file): string
    {
        $source = $this->files->read($root, $file);
        try {
            $this->injector->execute($source);
        } catch (PatchException $exception) {
            return $exception->getMessage();
        }

        if ($this->hasOwnRowId($root, $file)) {
            return 'The module has its own table with a row_id column, which must not be treated as staging.';
        }

        return '';
    }

    /**
     * Why a proposed change cannot be used.
     *
     * @param string $source
     * @param Finding $finding
     * @param string $newCode
     * @return string Empty when it can.
     */
    public function changeProblem(string $source, Finding $finding, string $newCode): string
    {
        if ($this->injector->isStaticContext($source, $finding->getStartLine())) {
            return 'The line is in a static function.';
        }

        if (!$this->injector->callsLinkField($newCode)) {
            return 'The change does not use the link field.';
        }

        $scope = $this->injector->functionUpTo($source, $finding->getEndLine());
        preg_match_all('#\$[A-Za-z_]\w*#', $newCode, $used);
        preg_match_all('#\$[A-Za-z_]\w*#', $scope, $known);
        $unknown = array_diff($used[0], $known[0], ['$this']);
        if ($unknown !== []) {
            return 'The change uses variables this function does not have: ' . implode(', ', array_unique($unknown));
        }

        return '';
    }

    /**
     * A renamed column also renames the result key, so code that still reads row_id from a row would get nothing.
     *
     * @param string $source The file as it would be after the changes.
     * @return bool
     */
    public function stillReadsColumn(string $source): bool
    {
        return preg_match('/\$\w+\[[\'"]row_id[\'"]\]|getRowId\s*\(|getData\(\s*[\'"]row_id[\'"]/', $source) === 1;
    }

    private function hasOwnRowId(string $root, string $file): bool
    {
        $module = implode('/', array_slice(explode('/', $file), 0, 4));
        $schema = $this->files->read($root, $module . '/etc/db_schema.xml');

        return preg_match('#<column\b[^>]*\bname="row_id"#', $schema) === 1;
    }

    /**
     * @param string $root
     * @param string $file
     * @return bool Whether other code builds on the class, so that its constructor has to stay.
     */
    public function constructorMustStay(string $root, string $file): bool
    {
        $source = $this->files->read($root, $file);

        return $this->useProblem($root, $this->classUsage->declared($source)) !== '';
    }

    /**
     * The one check that does not trust the reader: apart from the column name, the file must say the same.
     * What is inside a string and what is outside it are compared as different things, so that a comma or a
     * condition cannot move across a quote.
     *
     * @param string $before The whole file, or a whole statement.
     * @param string $after
     * @return bool
     */
    public function onlyColumnChanged(string $before, string $after): bool
    {
        $before = str_replace('getRowId()', "getData('row_id')", $before);
        $after = preg_replace('/\$this->getMigrationLinkField\s*\([^()]*\)/', self::LINK, $after) ?? '';

        return $this->skeleton($before) === $this->skeleton($after);
    }

    /**
     * Quotes, joining dots, braces and spacing differ between a written name and a concatenated one.
     */
    private function skeleton(string $code): string
    {
        if (!str_starts_with(ltrim($code), '<?php')) {
            $code = "<?php\n" . $code;
        }

        $skeleton = '';
        foreach (\PhpToken::tokenize($code) as $token) {
            if ($token->isIgnorable() || in_array($token->text, ['.', '"', '{', '}', '{$', '<?php'], true)) {
                continue;
            }

            if ($token->is(T_CONSTANT_ENCAPSED_STRING)) {
                $skeleton .= $this->text(substr($token->text, 1, -1));
                continue;
            }

            if ($token->is(T_ENCAPSED_AND_WHITESPACE)) {
                $skeleton .= $this->text(ltrim($token->text, '\''));
                continue;
            }

            $skeleton .= $token->text === self::LINK ? '#' : $token->text . ' ';
        }

        return $skeleton;
    }

    private function text(string $content): string
    {
        $marked = [];
        foreach (str_split(preg_replace('/\s+/', '', $content) ?? '') as $character) {
            $marked[] = $character === '' ? '' : "\x01" . $character;
        }

        return str_replace("\x01r\x01o\x01w\x01_\x01i\x01d", '#', implode('', $marked));
    }

    /**
     * A new constructor argument breaks subclasses and direct "new".
     */
    private function useProblem(string $root, string $class): string
    {
        $short = substr((string) strrchr('\\' . $class, '\\'), 1);
        foreach ($this->files->list($root, 'app/code') as $other) {
            if (!str_ends_with($other, '.php')) {
                continue;
            }

            $source = $this->files->read($root, $other);
            if (!str_contains($source, $short)) {
                continue;
            }

            if (in_array($class, $this->classUsage->parents($source), true)) {
                return 'Another class extends this one: ' . $other;
            }

            if (in_array($class, $this->classUsage->created($source), true)) {
                return 'The class is created directly with "new": ' . $other;
            }
        }

        return '';
    }
}
