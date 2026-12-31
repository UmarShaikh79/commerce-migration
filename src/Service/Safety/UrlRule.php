<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;

/**
 * settings.safety.urls: the copy answers under the test address and never sends a visitor to the live one.
 */
class UrlRule extends AbstractSafetyRule
{
    public function changes(array $entries, SafetyContext $context): array
    {
        $url = (string) $context->getBaseUrl();
        $secure = str_starts_with($url, 'https://') ? '1' : '0';
        $wanted = [
            'web/unsecure/base_url' => $url,
            'web/secure/base_url' => $url,
            'web/secure/use_in_frontend' => $secure,
            'web/secure/use_in_adminhtml' => $secure,
            'admin/url/use_custom' => '0',
        ];
        $changes = [];
        foreach ($wanted as $path => $value) {
            array_push($changes, ...$this->force($entries, $path, $value));
        }

        foreach ($entries as $entry) {
            $value = $this->derived((string) $entry->getPath());
            if ($value === null || (string) $entry->getValue() === $value) {
                continue;
            }

            $changes[] = $this->change($entry, $value);
        }

        return $changes;
    }

    /**
     * Addresses that must follow the base URL or stay empty.
     *
     * @param string $path
     * @return string|null
     */
    private function derived(string $path): ?string
    {
        if (preg_match('#^web/(unsecure|secure)/base_link_url$#', $path, $match) === 1) {
            return '{{' . $match[1] . '_base_url}}';
        }

        if (preg_match('#^web/(unsecure|secure)/base_(static|media)_url$#', $path) === 1) {
            return '';
        }

        return in_array($path, ['web/cookie/cookie_domain', 'admin/url/custom'], true) ? '' : null;
    }
}
