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

/**
 * Keeps an explanation short: few bullets, few words in each, and what is cut is marked.
 */
class ExplanationLimits
{
    public const HEADINGS = ['in_short', 'why', 'not_sure'];
    private const BULLETS = 5;
    private const WORDS = 20;
    private const CUT = '... (cut)';

    /**
     * @param array $reply
     * @return array<string, string[]> The three headings, each within the limits.
     */
    public function execute(array $reply): array
    {
        $result = [];
        foreach (self::HEADINGS as $heading) {
            $sentences = array_values(array_filter(array_map(
                [$this, 'sentence'],
                (array) ($reply[$heading] ?? [])
            )));
            if (count($sentences) > self::BULLETS) {
                $sentences = [...array_slice($sentences, 0, self::BULLETS - 1), self::CUT];
            }

            $result[$heading] = $sentences;
        }

        return $result;
    }

    private function sentence(mixed $sentence): string
    {
        if (!is_string($sentence)) {
            return '';
        }

        // Control characters could move the cursor or recolour the screen.
        $clean = trim((string) preg_replace('/[\\x00-\\x1F\\x7F\\s]+/', ' ', $sentence));
        $words = $clean === '' ? [] : explode(' ', $clean);
        if (count($words) <= self::WORDS) {
            return $clean;
        }

        return implode(' ', array_slice($words, 0, self::WORDS)) . ' ' . self::CUT;
    }
}
