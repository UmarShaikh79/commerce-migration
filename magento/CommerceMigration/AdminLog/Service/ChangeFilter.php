<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Service;

/**
 * Keeps only what changed, as Commerce stores it, and never a secret.
 */
class ChangeFilter
{
    private const SECRET = '/^key$|password|passwd|secret|token|api_?key|private_?key|encrypt|hash|salt|credential'
        . '|cc_number|cc_cid|cvv|confirmation|signature/i';

    private const ENCRYPTED = '/^\\d+:\\d+:/';

    /**
     * @param array $original Data before the save; empty for a new record.
     * @param array $result Data after the save; empty for a deleted record.
     * @param string[] $hidden More fields to leave out for this record.
     * @return array|null The before and after values to store; null when nothing changed.
     */
    public function execute(array $original, array $result, array $hidden = []): ?array
    {
        $original = $this->clean($original, $hidden);
        $result = $this->clean($result, $hidden);
        if ($original === []) {
            return $result === [] ? null : [['__was_created' => true], $result];
        }

        if ($result === []) {
            return [$original, ['__was_deleted' => true]];
        }

        $updated = [];
        foreach (array_intersect_key($original, $result) as $field => $value) {
            if ((string) $value !== (string) $result[$field]) {
                $updated[$field] = $result[$field];
            }
        }

        $added = array_diff_key($result, $original);
        if ($updated === [] && $added === []) {
            return null;
        }

        $before = array_intersect_key($original, $updated);

        return [$before === [] ? ['__no_changes' => true] : $before, array_merge($updated, $added)];
    }

    /**
     * Objects are dropped and lists are written one line each.
     */
    private function clean(array $data, array $hidden): array
    {
        $clean = [];
        foreach ($data as $field => $value) {
            if ($this->isHidden((string) $field, $hidden)) {
                continue;
            }

            if (is_array($value)) {
                foreach (array_filter($value, 'is_scalar') as $index => $item) {
                    $clean[$field . ' [' . $index . ']'] = $item;
                }

                continue;
            }

            if (is_object($value)) {
                continue;
            }

            if (is_string($value) && preg_match(self::ENCRYPTED, $value) === 1) {
                continue;
            }

            $clean[$field] = $value;
        }

        return $clean;
    }

    private function isHidden(string $field, array $hidden): bool
    {
        if (in_array($field, $hidden, true)) {
            return true;
        }

        return preg_match(self::SECRET, $field) === 1;
    }
}
