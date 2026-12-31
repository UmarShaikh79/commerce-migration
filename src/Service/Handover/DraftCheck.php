<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Handover;

use CommerceMigration\Data\Handover\Excerpt;

/**
 * What a reply about a company status must pass before it becomes a draft. Nothing here is relaxed on a retry.
 */
class DraftCheck
{
    private const FIELDS = ['label', 'can_login', 'can_order', 'in_short', 'why', 'not_sure', 'quotes'];
    private const QUOTE_FIELDS = ['file', 'line', 'text'];

    private StatusDeclarations $declarations;

    public function __construct(StatusDeclarations $declarations)
    {
        $this->declarations = $declarations;
    }

    /**
     * @param array $reply The decoded reply.
     * @param int $status
     * @param Excerpt[] $excerpts What was sent.
     * @return string Why the reply is dropped, or nothing.
     */
    public function execute(array $reply, int $status, array $excerpts): string
    {
        if (!$this->hasOnly($reply, self::FIELDS)) {
            return 'The reply does not have exactly the expected fields.';
        }

        if (!is_bool($reply['can_login']) || !is_bool($reply['can_order'])) {
            return 'can_login and can_order must be true or false.';
        }

        if (!is_string($reply['label']) || trim($reply['label']) === '') {
            return 'The reply has no label.';
        }

        if (!is_array($reply['quotes']) || $reply['quotes'] === []) {
            return 'The reply quotes no line.';
        }

        foreach (ExplanationLimits::HEADINGS as $heading) {
            if (!is_array($reply[$heading])) {
                return "The reply does not give $heading as a list.";
            }
        }

        return $this->quotes($reply['quotes'], $status, $excerpts);
    }

    /**
     * @param mixed $quotes What the reply quoted.
     * @param Excerpt[] $excerpts What was sent.
     * @return array The quotes that are in the file where they say.
     */
    public function provenQuotes(mixed $quotes, array $excerpts): array
    {
        $sent = $this->sentLines($excerpts);

        return array_values(array_filter(
            is_array($quotes) ? $quotes : [],
            fn (mixed $quote): bool => $this->provenLine($quote, $sent) !== null
        ));
    }

    private function sentLines(array $excerpts): array
    {
        $sent = [];
        foreach ($excerpts as $excerpt) {
            $sent[$excerpt->getFile()] = $excerpt->getLines();
        }

        return $sent;
    }

    private function provenLine(mixed $quote, array $sent): ?string
    {
        if (!is_array($quote) || !$this->hasOnly($quote, self::QUOTE_FIELDS)) {
            return null;
        }

        $line = $sent[(string) $quote['file']][(int) $quote['line']] ?? null;

        return $line !== null && trim($line) === trim((string) $quote['text']) ? $line : null;
    }

    private function quotes(array $quotes, int $status, array $excerpts): string
    {
        $sent = $this->sentLines($excerpts);
        $names = $this->constantNames($status, $sent);
        $about = false;
        $tested = !$this->hasTest($sent);
        foreach ($quotes as $quote) {
            if (!is_array($quote) || !$this->hasOnly($quote, self::QUOTE_FIELDS)) {
                return 'A quote does not have exactly a file, a line and a text.';
            }

            $line = $this->provenLine($quote, $sent);
            if ($line === null) {
                return 'A quoted line is not in the file at that place: ' . $quote['file'] . ':' . $quote['line'];
            }

            $about = $about ?: $this->isAbout((string) $quote['file'], $line, $status, $names);
            $tested = $tested ?: preg_match($this->declarations->usage([]), $line) === 1;
        }

        if (!$about) {
            return 'No quoted line is about this status.';
        }

        return $tested ? '' : 'The code tests statuses, but no quoted line shows such a test.';
    }

    private function hasTest(array $sent): bool
    {
        $test = $this->declarations->usage([]);
        foreach ($sent as $lines) {
            if (preg_grep($test, $lines) !== []) {
                return true;
            }
        }

        return false;
    }

    private function isAbout(string $file, string $line, int $status, string $names): bool
    {
        if ($this->declarations->declares($file, $line, $status)) {
            return true;
        }

        return preg_match($names, $line) === 1;
    }

    private function constantNames(int $status, array $sent): string
    {
        $names = [];
        foreach ($sent as $lines) {
            foreach ($lines as $line) {
                $names[] = $this->declarations->constantName($line, $status);
            }
        }

        $names = array_unique(array_filter($names));

        return $names === [] ? '/(?!)/' : '/\b(' . implode('|', $names) . ')\b/';
    }

    private function hasOnly(array $values, array $fields): bool
    {
        return count($values) === count($fields) && array_diff($fields, array_keys($values)) === [];
    }
}
